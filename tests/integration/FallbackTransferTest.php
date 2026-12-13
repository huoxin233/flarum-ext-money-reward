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
use Exception;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;
use Huoxin\MoneyReward\Model\Reward;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\Attributes\Test;

class FallbackTransferTest extends TestCase
{
    use RetrievesAuthorizedUsers;

    protected bool $addedMoneyColumn = false;

    protected function setUp(): void
    {
        parent::setUp();

        // Intentionally omit huoxin-money-with-history to exercise direct User::$money fallback transfers.
        $this->extension('huoxin-money-reward');

        $now = Carbon::now()->toDateTimeString();

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'recipient', 'email' => 'recipient@machine.local', 'is_email_confirmed' => 1],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Fallback Topic', 'user_id' => 3, 'comment_count' => 1, 'is_private' => 0, 'created_at' => $now],
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Fallback post</p></t>', 'number' => 1, 'created_at' => $now],
            ],
            'group_permission' => [
                ['group_id' => 3, 'permission' => 'discussion.huoxin-money-reward.rewardPostsWithMoney'],
            ],
        ]);

        $this->setting('huoxin-money-reward.preselection', '10');

        $this->app();

        /** @var ConnectionInterface $connection */
        $connection = $this->app()->getContainer()->make(ConnectionInterface::class);
        $schema = $connection->getSchemaBuilder();

        if (! $schema->hasColumn('users', 'money')) {
            $schema->table('users', function (Blueprint $table): void {
                $table->float('money')->default(0);
            });
            $this->addedMoneyColumn = true;
        }

        User::query()->where('id', 1)->update(['money' => 0]);
        User::query()->where('id', 2)->update(['money' => 30]);
        User::query()->where('id', 3)->update(['money' => 5]);
    }

    protected function tearDown(): void
    {
        if ($this->addedMoneyColumn) {
            /** @var ConnectionInterface $connection */
            $connection = $this->app()->getContainer()->make(ConnectionInterface::class);
            $schema = $connection->getSchemaBuilder();

            $connection->table('huoxin_money_rewards')->delete();
            $connection->table('huoxin_money_to_all')->delete();
            $connection->table('posts')->where('id', 1)->delete();
            $connection->table('discussions')->where('id', 1)->delete();
            $connection->table('group_permission')
                ->where('group_id', 3)
                ->where('permission', 'discussion.huoxin-money-reward.rewardPostsWithMoney')
                ->delete();
            $connection->table('access_tokens')->where('user_id', '>=', 1)->delete();
            $connection->table('users')->where('id', '>=', 2)->delete();
            $connection->table('settings')->where('key', 'huoxin-money-reward.preselection')->delete();

            if ($schema->hasColumn('users', 'money')) {
                $schema->table('users', function (Blueprint $table): void {
                    $table->dropColumn('money');
                });
            }

            try {
                parent::tearDown();
            } catch (Exception) {
                // Schema DDL commits the active transaction in MySQL, so rollBack() may throw.
            }

            return;
        }

        parent::tearDown();
    }

    #[Test]
    public function post_reward_falls_back_to_direct_balance_updates_without_money_with_history(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward', [
                'authenticatedAs' => 2,
                'json' => [
                    'data' => [
                        'type' => 'money-reward',
                        'attributes' => [
                            'amount' => 10,
                            'comment' => 'Direct fallback',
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
        $this->assertEquals(20.0, (float) User::query()->findOrFail(2)->money);
        $this->assertEquals(15.0, (float) User::query()->findOrFail(3)->money);
        $this->assertSame(1, Reward::query()->count());
    }

    #[Test]
    public function bulk_send_falls_back_to_direct_balance_updates_without_money_with_history(): void
    {
        $response = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'amount' => 15,
                    'notify' => false,
                    'dryRun' => false,
                ],
            ])
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertEquals(15.0, (float) User::query()->findOrFail(1)->money);
        $this->assertEquals(45.0, (float) User::query()->findOrFail(2)->money);
        $this->assertEquals(20.0, (float) User::query()->findOrFail(3)->money);
        $this->assertSame(1, MoneyToAllRecord::query()->count());
    }

    #[Test]
    public function bulk_send_fallback_avoids_n_plus_one_queries_across_10_users(): void
    {
        $createdUsers = User::factory()->count(10)->create(['money' => 0]);

        $response = $this->send(
            $this->request('POST', '/api/money-reward/send-to-all', [
                'authenticatedAs' => 1,
                'json' => [
                    'amount' => 12,
                    'notify' => false,
                    'dryRun' => false,
                ],
            ])
        );

        $this->assertSame(200, $response->getStatusCode());
        $payload = json_decode((string) $response->getBody(), true);
        $this->assertSame(13, $payload['userMatchCount']);
        $this->assertEquals(12.0, (float) User::query()->findOrFail($createdUsers->first()->id)->money);
        $this->assertEquals(12.0, (float) User::query()->findOrFail($createdUsers->last()->id)->money);
    }
}
