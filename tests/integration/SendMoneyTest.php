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
use Flarum\Group\Group;
use Flarum\Notification\Notification;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;
use Huoxin\MoneyWithHistory\Model\UserMoneyHistory;
use PHPUnit\Framework\Attributes\Test;

class SendMoneyTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-suspend');
        $this->extension('huoxin-money-with-history');
        $this->extension('flarum-audit');
        $this->extension('huoxin-money-reward');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                [
                    'id' => 3,
                    'username' => 'suspended',
                    'email' => 'suspended@machine.local',
                    'is_email_confirmed' => 1,
                    'suspended_until' => Carbon::now()->addDays(5)->toDateTimeString(),
                    'last_seen_at' => Carbon::now()->subDays(1)->toDateTimeString(),
                ],
                [
                    'id' => 4,
                    'username' => 'inactive',
                    'email' => 'inactive@machine.local',
                    'is_email_confirmed' => 1,
                    'last_seen_at' => Carbon::now()->subDays(30)->toDateTimeString(),
                ],
            ],
            Group::class => [
                ['id' => 10, 'name_singular' => 'VIP', 'name_plural' => 'VIPs', 'color' => '#000', 'icon' => 'fas fa-star'],
            ],
            'group_user' => [
                ['user_id' => 4, 'group_id' => 10],
            ],
        ]);

        $this->app();

        User::query()->where('id', 2)->update([
            'last_seen_at' => Carbon::now()->subHours(1)->toDateTimeString(),
            'money' => 10,
        ]);
        User::query()->whereIn('id', [1, 3, 4])->update(['money' => 0]);
    }

    #[Test]
    public function non_admin_cannot_send_money_to_all(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 2,
                'json' => ['amount' => 10, 'dryRun' => false],
            ])
        );

        $this->assertSame(403, $response->getStatusCode());
    }

    #[Test]
    public function dry_run_counts_matching_users_without_mutating_state(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'amount' => '',
                    'suspended' => false,
                    'lastActivity' => Carbon::now()->subDays(7)->toDateString(),
                    'dryRun' => true,
                ],
            ])
        );

        $payload = json_decode((string) $response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode());
        // User 1 (authenticated admin) has last_seen_at refreshed by AuthenticateWithSession; user 2 is active, 3 is suspended, 4 is inactive.
        $this->assertSame(2, $payload['userMatchCount']);
        $this->assertSame(0, MoneyToAllRecord::query()->count());
        $this->assertSame(0, AuditLog::query()->where('action', 'money_reward.bulk_sent')->count());
    }

    #[Test]
    public function invalid_last_activity_date_returns_422(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'lastActivity' => 'not-a-date',
                    'dryRun' => true,
                ],
            ])
        );

        $this->assertSame(422, $response->getStatusCode());
    }

    #[Test]
    public function bulk_send_distributes_money_sends_notifications_and_logs_audit(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'amount' => 20,
                    'suspended' => false,
                    'lastActivity' => Carbon::now()->subDays(7)->toDateString(),
                    'notify' => true,
                    'message' => 'Event Bonus!',
                    'dryRun' => false,
                ],
            ])
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertEquals(20.0, (float) User::query()->findOrFail(1)->money);
        $this->assertEquals(30.0, (float) User::query()->findOrFail(2)->money);
        $this->assertEquals(0.0, (float) User::query()->findOrFail(3)->money);
        $this->assertEquals(0.0, (float) User::query()->findOrFail(4)->money);
        $this->assertSame(1, MoneyToAllRecord::query()->count());
        $this->assertSame(1, Notification::query()->where('type', 'moneyToAll')->where('user_id', 2)->count());

        $audit = AuditLog::query()->where('action', 'money_reward.bulk_sent')->first();
        $this->assertNotNull($audit);
        $this->assertEquals(20, $audit->payload['amount']);
        $this->assertSame(2, $audit->payload['user_count']);
        $this->assertTrue($audit->payload['notify']);

        $historyCount = UserMoneyHistory::query()
            ->where('source', 'MONEY_TO_ALL')
            ->where('source_key', 'huoxin-money-reward.forum.money-history.money_received')
            ->count();
        $this->assertSame(2, $historyCount);
    }

    #[Test]
    public function admin_can_target_specific_groups_and_users(): void
    {
        // Dry run with empty groupIds returns 0 instead of 422
        $emptyPreview = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'groups',
                    'groupIds' => [],
                    'dryRun' => true,
                ],
            ])
        );
        $this->assertSame(200, $emptyPreview->getStatusCode());
        $this->assertSame(0, json_decode((string) $emptyPreview->getBody(), true)['userMatchCount']);

        // Submitting empty groupIds fails validation
        $emptySubmit = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'groups',
                    'groupIds' => [],
                    'amount' => 10,
                    'dryRun' => false,
                ],
            ])
        );
        $this->assertSame(422, $emptySubmit->getStatusCode());

        // Target VIP group (user 4 only)
        $groupResponse = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'groups',
                    'groupIds' => [10],
                    'amount' => 15,
                    'notify' => false,
                    'dryRun' => false,
                ],
            ])
        );
        $this->assertSame(200, $groupResponse->getStatusCode());
        $this->assertSame(1, json_decode((string) $groupResponse->getBody(), true)['userMatchCount']);
        $this->assertEquals(15.0, (float) User::query()->findOrFail(4)->money);
        $this->assertEquals(10.0, (float) User::query()->findOrFail(2)->money);

        // Target specific user IDs ([2])
        $userResponse = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'users',
                    'userIds' => [2],
                    'amount' => 25,
                    'notify' => false,
                    'dryRun' => false,
                ],
            ])
        );
        $this->assertSame(200, $userResponse->getStatusCode());
        $this->assertSame(1, json_decode((string) $userResponse->getBody(), true)['userMatchCount']);
        $this->assertEquals(35.0, (float) User::query()->findOrFail(2)->money);
        $this->assertEquals(0.0, (float) User::query()->findOrFail(1)->money);

        $latestAudit = AuditLog::query()->where('action', 'money_reward.bulk_sent')->orderByDesc('id')->first();
        $this->assertNotNull($latestAudit);
        $this->assertSame('users', $latestAudit->payload['target_type']);
        $this->assertSame([2], $latestAudit->payload['user_ids']);

        // Gambit/search filter: empty filter returns 0 on dryRun and 422 on submit
        $emptyFilterPreview = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'filter',
                    'filter' => [],
                    'dryRun' => true,
                ],
            ])
        );
        $this->assertSame(200, $emptyFilterPreview->getStatusCode());
        $this->assertSame(0, json_decode((string) $emptyFilterPreview->getBody(), true)['userMatchCount']);

        $invalidFilterSubmit = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'filter',
                    'filter' => ['nonexistentFilter' => '1'],
                    'amount' => 5,
                    'dryRun' => false,
                ],
            ])
        );
        $this->assertSame(422, $invalidFilterSubmit->getStatusCode());

        // Gambit/search filter: match group 10 and username fulltext via UserSearcher filters
        $gambitResponse = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'filter',
                    'filter' => ['group' => '10'],
                    'filterQuery' => 'group:10',
                    'amount' => 10,
                    'notify' => false,
                    'dryRun' => false,
                ],
            ])
        );
        $this->assertSame(200, $gambitResponse->getStatusCode());
        $this->assertSame(1, json_decode((string) $gambitResponse->getBody(), true)['userMatchCount']);
        $this->assertEquals(25.0, (float) User::query()->findOrFail(4)->money);

        $gambitAudit = AuditLog::query()->where('action', 'money_reward.bulk_sent')->orderByDesc('id')->first();
        $this->assertNotNull($gambitAudit);
        $this->assertSame('filter', $gambitAudit->payload['target_type']);
        $this->assertSame('group:10', $gambitAudit->payload['filter_query']);

        // Combined recipients union: VIP group (user 4) + specific user 2 without duplicating either
        $combinedEmpty = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'recipients',
                    'groupIds' => [],
                    'userIds' => [],
                    'amount' => 10,
                    'dryRun' => false,
                ],
            ])
        );
        $this->assertSame(422, $combinedEmpty->getStatusCode());

        $combinedResponse = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'targetType' => 'recipients',
                    'groupIds' => [10],
                    'userIds' => [2, 4],
                    'amount' => 5,
                    'notify' => false,
                    'dryRun' => false,
                ],
            ])
        );
        $this->assertSame(200, $combinedResponse->getStatusCode());
        $this->assertSame(2, json_decode((string) $combinedResponse->getBody(), true)['userMatchCount']);
        $this->assertEquals(40.0, (float) User::query()->findOrFail(2)->money);
        $this->assertEquals(30.0, (float) User::query()->findOrFail(4)->money);
    }
}
