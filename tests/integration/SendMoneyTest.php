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
}
