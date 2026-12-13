<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\MoneyReward\Tests\integration;

use Carbon\Carbon;
use Flarum\Audit\AuditLog;
use Flarum\Discussion\Discussion;
use Flarum\Extend\ModelVisibility;
use Flarum\Group\Group;
use Flarum\Post\Post;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\Tags\Tag;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Huoxin\MoneyReward\Model\Reward;
use Huoxin\MoneyWithHistory\Model\UserMoneyHistory;
use Illuminate\Database\Eloquent\Builder;
use PHPUnit\Framework\Attributes\Test;

class PostRewardTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags');
        $this->extension('huoxin-money-with-history');
        $this->extension('flarum-audit');
        $this->extension('huoxin-money-reward');

        $this->extend(
            (new ModelVisibility(Discussion::class))
                ->scope(function (User $actor, Builder $query): void {
                    if ((int) $actor->id === 2) {
                        $query->orWhere('discussions.id', 2);
                    }
                }, 'viewPrivate')
        );

        $now = Carbon::now()->toDateTimeString();

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'recipient', 'email' => 'recipient@machine.local', 'is_email_confirmed' => 1, 'money' => 10],
                ['id' => 4, 'username' => 'minter', 'email' => 'minter@machine.local', 'is_email_confirmed' => 1, 'money' => 25],
            ],
            Group::class => [
                ['id' => 10, 'name_singular' => 'Minter', 'name_plural' => 'Minters', 'color' => '#000', 'icon' => 'fas fa-coins'],
            ],
            'group_user' => [
                ['user_id' => 4, 'group_id' => 10],
            ],
            Tag::class => [
                ['id' => 1, 'name' => 'General', 'slug' => 'general', 'is_restricted' => 0],
                ['id' => 2, 'name' => 'Restricted', 'slug' => 'restricted', 'is_restricted' => 1],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Public Topic', 'user_id' => 3, 'comment_count' => 2, 'is_private' => 0, 'created_at' => $now],
                ['id' => 2, 'title' => 'Private Topic', 'user_id' => 3, 'comment_count' => 1, 'is_private' => 1, 'created_at' => $now],
                ['id' => 3, 'title' => 'Restricted Tag Topic', 'user_id' => 3, 'comment_count' => 1, 'is_private' => 0, 'created_at' => $now],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
                ['discussion_id' => 3, 'tag_id' => 2],
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Public post</p></t>', 'number' => 1, 'created_at' => $now],
                ['id' => 2, 'discussion_id' => 1, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Hidden post</p></t>', 'number' => 2, 'hidden_at' => $now, 'created_at' => $now],
                ['id' => 3, 'discussion_id' => 2, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Private post</p></t>', 'number' => 1, 'created_at' => $now],
                ['id' => 4, 'discussion_id' => 3, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Restricted post</p></t>', 'number' => 1, 'created_at' => $now],
                ['id' => 5, 'discussion_id' => 1, 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>Own post</p></t>', 'number' => 3, 'created_at' => $now],
            ],
            'group_permission' => [
                ['group_id' => 3, 'permission' => 'discussion.huoxin-money-reward.rewardPostsWithMoney'],
                ['group_id' => 3, 'permission' => 'discussion.hidePosts'],
                ['group_id' => 3, 'permission' => 'tag2.viewForum'],
                ['group_id' => 10, 'permission' => 'huoxin-money-reward.createMoney'],
            ],
        ]);

        $this->setting('huoxin-money-reward.preselection', '5, 10');
        $this->setting('huoxin-money-reward.reward_private_posts', false);
        $this->setting('huoxin-money-reward.min', 1);
        $this->setting('huoxin-money-reward.decimals', 2);

        $this->app();

        User::query()->where('id', 2)->update(['money' => 50]);
    }

    #[Test]
    public function normal_user_can_reward_public_post_with_preselection_without_audit_bloat(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward', [
                'authenticatedAs' => 2,
                'json' => [
                    'data' => [
                        'type' => 'money-reward',
                        'attributes' => [
                            'amount' => 10,
                            'comment' => '',
                            'createMoney' => false,
                        ],
                        'relationships' => [
                            'post' => [
                                'data' => ['type' => 'posts', 'id' => '1'],
                            ],
                        ],
                    ],
                ],
            ])
        );

        $this->assertSame(201, $response->getStatusCode());

        $giver = User::query()->findOrFail(2);
        $recipient = User::query()->findOrFail(3);
        $reward = Reward::query()->firstOrFail();

        $this->assertEquals(40.0, (float) $giver->money);
        $this->assertEquals(20.0, (float) $recipient->money);
        $this->assertEquals(10.0, (float) $reward->amount);
        $this->assertNull($reward->comment);
        $this->assertFalse((bool) $reward->new_money);
        $this->assertSame(0, AuditLog::query()->where('action', 'money_reward.post_reward_created')->count());

        $sentHistory = UserMoneyHistory::query()->where('user_id', 2)->first();
        $receivedHistory = UserMoneyHistory::query()->where('user_id', 3)->first();
        $this->assertNotNull($sentHistory);
        $this->assertSame('POST_TIP_REWARD', $sentHistory->source);
        $this->assertSame('huoxin-money-reward.forum.money-history.sent', $sentHistory->source_key);
        $this->assertEquals(-10.0, (float) $sentHistory->balance_delta);
        $this->assertNotNull($receivedHistory);
        $this->assertSame('POST_TIP_REWARD', $receivedHistory->source);
        $this->assertSame('huoxin-money-reward.forum.money-history.received', $receivedHistory->source_key);
        $this->assertEquals(10.0, (float) $receivedHistory->balance_delta);
    }

    #[Test]
    public function zero_amount_returns_validation_error(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward', [
                'authenticatedAs' => 2,
                'json' => [
                    'data' => [
                        'type' => 'money-reward',
                        'attributes' => [
                            'amount' => 0,
                        ],
                        'relationships' => [
                            'post' => [
                                'data' => ['type' => 'posts', 'id' => '1'],
                            ],
                        ],
                    ],
                ],
            ])
        );

        $this->assertSame(422, $response->getStatusCode());
    }

    #[Test]
    public function staff_with_create_money_can_mint_reward_and_log_audit(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'type' => 'money-reward',
                        'attributes' => [
                            'amount' => 5,
                            'createMoney' => true,
                            'comment' => 'Staff bonus',
                        ],
                        'relationships' => [
                            'post' => [
                                'data' => ['type' => 'posts', 'id' => '1'],
                            ],
                        ],
                    ],
                ],
            ])
        );

        $this->assertSame(201, $response->getStatusCode());
        $this->assertEquals(25.0, (float) User::query()->findOrFail(4)->money);
        $this->assertEquals(15.0, (float) User::query()->findOrFail(3)->money);

        $audit = AuditLog::query()->where('action', 'money_reward.post_reward_created')->first();
        $this->assertNotNull($audit);
        $this->assertSame(1, $audit->payload['discussion_id']);
        $this->assertSame(1, $audit->payload['post_id']);
        $this->assertSame(3, $audit->payload['user_id']);
        $this->assertEquals(5, $audit->payload['amount']);

        $this->assertSame(0, UserMoneyHistory::query()->where('user_id', 4)->count());
        $mintedHistory = UserMoneyHistory::query()->where('user_id', 3)->first();
        $this->assertNotNull($mintedHistory);
        $this->assertSame('POST_TIP_REWARD', $mintedHistory->source);
        $this->assertSame('huoxin-money-reward.forum.money-history.received', $mintedHistory->source_key);
        $this->assertEquals(5.0, (float) $mintedHistory->balance_delta);
    }

    #[Test]
    public function private_hidden_own_and_unpermitted_tag_posts_cannot_be_rewarded(): void
    {
        $rewardPayload = fn (string $postId): array => [
            'authenticatedAs' => 2,
            'json' => [
                'data' => [
                    'type' => 'money-reward',
                    'attributes' => ['amount' => 5],
                    'relationships' => [
                        'post' => [
                            'data' => ['type' => 'posts', 'id' => $postId],
                        ],
                    ],
                ],
            ],
        ];

        // Private discussion blocked by default
        $this->assertSame(403, $this->send($this->request('POST', '/api/money-reward', $rewardPayload('3')))->getStatusCode());

        // Hidden post blocked
        $this->assertSame(403, $this->send($this->request('POST', '/api/money-reward', $rewardPayload('2')))->getStatusCode());

        // Own post blocked
        $this->assertSame(403, $this->send($this->request('POST', '/api/money-reward', $rewardPayload('5')))->getStatusCode());

        // Restricted tag without per-tag permission blocked
        $this->assertSame(403, $this->send($this->request('POST', '/api/money-reward', $rewardPayload('4')))->getStatusCode());

        // Enabling reward_private_posts allows rewarding the private discussion post
        $this->app()->getContainer()->make(SettingsRepositoryInterface::class)->set('huoxin-money-reward.reward_private_posts', true);
        $this->assertSame(201, $this->send($this->request('POST', '/api/money-reward', $rewardPayload('3')))->getStatusCode());
    }

    #[Test]
    public function discussion_and_posts_with_10_rewarded_posts_avoid_n_plus_one_queries(): void
    {
        $now = Carbon::now();
        $discussion = Discussion::factory()->create([
            'title' => 'Many Rewards Topic',
            'user_id' => 3,
            'comment_count' => 10,
            'is_private' => 0,
            'created_at' => $now,
        ]);
        $discussion->tags()->attach(1);

        for ($i = 0; $i < 10; $i++) {
            $giver = User::factory()->create(['username' => 'tipper_'.$i]);
            $postId = (int) $this->database()->table('posts')->insertGetId([
                'discussion_id' => $discussion->id,
                'user_id' => 3,
                'type' => 'comment',
                'content' => '<t><p>Rewarded post '.$i.'</p></t>',
                'number' => $i + 1,
                'is_private' => 0,
                'created_at' => $now->toDateTimeString(),
            ]);

            $reward = new Reward();
            $reward->post_id = $postId;
            $reward->giver_user_id = (int) $giver->id;
            $reward->receiver_user_id = 3;
            $reward->amount = 10;
            $reward->new_money = false;
            $reward->comment = 'Tip '.$i;
            $reward->created_at = $now;
            $reward->updated_at = $now;
            $reward->save();
        }

        // RepeatedQueryDetector verifies no N+1 when listing 10 rewarded posts with tags enabled.
        $postsResponse = $this->send(
            $this->request('GET', '/api/posts', ['authenticatedAs' => 2])
                ->withQueryParams(['filter' => ['discussion' => (string) $discussion->id]])
        );
        $this->assertSame(200, $postsResponse->getStatusCode());
        $postsPayload = json_decode((string) $postsResponse->getBody(), true);
        $this->assertCount(10, $postsPayload['data']);
        $this->assertNotEmpty(array_filter(
            $postsPayload['included'] ?? [],
            fn (array $item): bool => ($item['type'] ?? null) === 'money-reward'
        ));

        $discussionResponse = $this->send(
            $this->request('GET', '/api/discussions/'.$discussion->id, ['authenticatedAs' => 2])
        );
        $this->assertSame(200, $discussionResponse->getStatusCode());
    }
}
