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
            $this->request('POST', '/api/posts/1/money-reward', [
                'authenticatedAs' => 2,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'amount' => 10,
                            'comment' => '',
                            'createMoney' => false,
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
            $this->request('POST', '/api/posts/1/money-reward', [
                'authenticatedAs' => 2,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'amount' => 0,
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
            $this->request('POST', '/api/posts/1/money-reward', [
                'authenticatedAs' => 4,
                'json' => [
                    'data' => [
                        'attributes' => [
                            'amount' => 5,
                            'createMoney' => true,
                            'comment' => 'Staff bonus',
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
        $payload = ['json' => ['data' => ['attributes' => ['amount' => 5]]]];

        // Private discussion blocked by default
        $this->assertSame(403, $this->send($this->request('POST', '/api/posts/3/money-reward', ['authenticatedAs' => 2] + $payload))->getStatusCode());

        // Hidden post blocked
        $this->assertSame(403, $this->send($this->request('POST', '/api/posts/2/money-reward', ['authenticatedAs' => 2] + $payload))->getStatusCode());

        // Own post blocked
        $this->assertSame(403, $this->send($this->request('POST', '/api/posts/5/money-reward', ['authenticatedAs' => 2] + $payload))->getStatusCode());

        // Restricted tag without per-tag permission blocked
        $this->assertSame(403, $this->send($this->request('POST', '/api/posts/4/money-reward', ['authenticatedAs' => 2] + $payload))->getStatusCode());

        // Enabling reward_private_posts allows rewarding the private discussion post
        $this->app()->getContainer()->make(SettingsRepositoryInterface::class)->set('huoxin-money-reward.reward_private_posts', true);
        $this->assertSame(201, $this->send($this->request('POST', '/api/posts/3/money-reward', ['authenticatedAs' => 2] + $payload))->getStatusCode());
    }
}
