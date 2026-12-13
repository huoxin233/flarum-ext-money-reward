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
use Flarum\Discussion\Discussion;
use Flarum\Group\Group;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Huoxin\MoneyReward\Model\Reward;
use PHPUnit\Framework\Attributes\Test;

class RewardHistoryTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('huoxin-money-with-history');
        $this->extension('huoxin-money-reward');

        $now = Carbon::now();

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'receiver', 'email' => 'receiver@machine.local', 'is_email_confirmed' => 1, 'money' => 0],
                ['id' => 4, 'username' => 'auditor', 'email' => 'auditor@machine.local', 'is_email_confirmed' => 1, 'money' => 0],
            ],
            Group::class => [
                ['id' => 10, 'name_singular' => 'Auditor', 'name_plural' => 'Auditors', 'color' => '#000', 'icon' => 'fas fa-shield-alt'],
            ],
            'group_user' => [
                ['user_id' => 4, 'group_id' => 10],
            ],
            'group_permission' => [
                ['group_id' => 3, 'permission' => 'huoxin-money-reward.seeMoneyRewardHistory'],
                ['group_id' => 10, 'permission' => 'huoxin-money-reward.auditPrivateRewards'],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Public Discussion', 'user_id' => 3, 'comment_count' => 1, 'is_private' => 0, 'created_at' => $now->toDateTimeString()],
                ['id' => 2, 'title' => 'Secret Discussion Title', 'user_id' => 3, 'comment_count' => 1, 'is_private' => 1, 'created_at' => $now->toDateTimeString()],
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Public text</p></t>', 'number' => 1, 'created_at' => $now->toDateTimeString()],
                ['id' => 2, 'discussion_id' => 2, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Top secret body</p></t>', 'number' => 1, 'created_at' => $now->toDateTimeString()],
            ],
            Reward::class => [
                ['id' => 1, 'post_id' => 1, 'giver_user_id' => 1, 'receiver_user_id' => 3, 'amount' => 10, 'new_money' => 0, 'comment' => 'Public comment', 'created_at' => $now->copy()->subMinutes(2)->toDateTimeString(), 'updated_at' => $now->copy()->subMinutes(2)->toDateTimeString()],
                ['id' => 2, 'post_id' => 2, 'giver_user_id' => 1, 'receiver_user_id' => 3, 'amount' => 25, 'new_money' => 0, 'comment' => 'Secret comment', 'created_at' => $now->copy()->subMinute()->toDateTimeString(), 'updated_at' => $now->copy()->subMinute()->toDateTimeString()],
            ],
        ]);

        $this->app();
    }

    #[Test]
    public function non_auditor_sees_redacted_placeholder_without_private_post_content_or_title(): void
    {
        $response = $this->send(
            $this->request('GET', '/api/money-reward', [
                'authenticatedAs' => 2,
            ])->withQueryParams(['filter' => ['user' => '3']])
        );

        $this->assertSame(200, $response->getStatusCode());

        $body = (string) $response->getBody();
        $payload = json_decode($body, true);

        $this->assertStringNotContainsString('Top secret body', $body);
        $this->assertStringNotContainsString('Secret Discussion Title', $body);
        $this->assertStringNotContainsString('Secret comment', $body);

        // Newest first (id 2 is private, id 1 is public)
        $this->assertCount(2, $payload['data']);
        $this->assertTrue($payload['data'][0]['attributes']['postRedacted']);
        $this->assertNull($payload['data'][0]['attributes']['comment']);
        $this->assertEquals(25, $payload['data'][0]['attributes']['amount']);
        $this->assertFalse($payload['data'][1]['attributes']['postRedacted']);
        $this->assertSame('Public comment', $payload['data'][1]['attributes']['comment']);
    }

    #[Test]
    public function auditor_can_view_private_post_details_for_audit(): void
    {
        $response = $this->send(
            $this->request('GET', '/api/money-reward', [
                'authenticatedAs' => 4,
            ])->withQueryParams(['filter' => ['user' => '3']])
        );

        $this->assertSame(200, $response->getStatusCode());

        $body = (string) $response->getBody();
        $payload = json_decode($body, true);

        $this->assertStringContainsString('Secret Discussion Title', $body);
        $this->assertStringContainsString('Secret comment', $body);
        $this->assertFalse($payload['data'][0]['attributes']['postRedacted']);
    }

    #[Test]
    public function reward_history_supports_pagination(): void
    {
        $page1 = json_decode((string) $this->send(
            $this->request('GET', '/api/money-reward', ['authenticatedAs' => 4])
                ->withQueryParams(['filter' => ['user' => '3'], 'page' => ['limit' => 1, 'offset' => 0]])
        )->getBody(), true);

        $this->assertCount(1, $page1['data']);
        $this->assertSame('2', $page1['data'][0]['id']);
        $this->assertArrayHasKey('next', $page1['links']);

        $page2 = json_decode((string) $this->send(
            $this->request('GET', '/api/money-reward', ['authenticatedAs' => 4])
                ->withQueryParams(['filter' => ['user' => '3'], 'page' => ['limit' => 1, 'offset' => 1]])
        )->getBody(), true);

        $this->assertCount(1, $page2['data']);
        $this->assertSame('1', $page2['data'][0]['id']);
        $this->assertArrayNotHasKey('next', $page2['links']);
    }

    #[Test]
    public function reward_history_avoids_n_plus_one_queries_across_10_rewards(): void
    {
        $now = Carbon::now();
        $targetUser = User::factory()->create(['username' => 'bulk_receiver']);

        for ($i = 0; $i < 10; $i++) {
            $giver = User::factory()->create(['username' => 'giver_'.$i]);
            $discussion = Discussion::factory()->create([
                'title' => 'Discussion '.$i,
                'user_id' => $targetUser->id,
                'is_private' => $i % 2,
                'created_at' => $now,
            ]);
            $postId = (int) $this->database()->table('posts')->insertGetId([
                'discussion_id' => $discussion->id,
                'user_id' => $targetUser->id,
                'type' => 'comment',
                'content' => '<t><p>Post body '.$i.'</p></t>',
                'number' => 1,
                'is_private' => 0,
                'created_at' => $now->toDateTimeString(),
            ]);

            $reward = new Reward();
            $reward->post_id = $postId;
            $reward->giver_user_id = (int) $giver->id;
            $reward->receiver_user_id = (int) $targetUser->id;
            $reward->amount = 5 + $i;
            $reward->new_money = false;
            $reward->comment = 'Comment '.$i;
            $reward->created_at = $now->copy()->subMinutes(10 - $i);
            $reward->updated_at = $now->copy()->subMinutes(10 - $i);
            $reward->save();
        }

        // Non-auditor receives 10 rewards with 5 redacted; RepeatedQueryDetector enforces no N+1.
        $normalResponse = $this->send(
            $this->request('GET', '/api/money-reward', ['authenticatedAs' => 2])
                ->withQueryParams(['filter' => ['user' => (string) $targetUser->id]])
        );
        $this->assertSame(200, $normalResponse->getStatusCode());
        $normalPayload = json_decode((string) $normalResponse->getBody(), true);
        $this->assertCount(10, $normalPayload['data']);

        // Auditor receives all 10 rewards unredacted including private discussions; zero N+1.
        $auditorResponse = $this->send(
            $this->request('GET', '/api/money-reward', ['authenticatedAs' => 4])
                ->withQueryParams(['filter' => ['user' => (string) $targetUser->id]])
        );
        $this->assertSame(200, $auditorResponse->getStatusCode());
        $auditorPayload = json_decode((string) $auditorResponse->getBody(), true);
        $this->assertCount(10, $auditorPayload['data']);
        $this->assertStringContainsString('Discussion 1', (string) $auditorResponse->getBody());
    }
}
