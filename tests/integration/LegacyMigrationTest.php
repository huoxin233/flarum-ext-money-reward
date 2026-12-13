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
use Flarum\Testing\integration\TestCase;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Schema\Blueprint;
use PHPUnit\Framework\Attributes\Test;

class LegacyMigrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('huoxin-money-reward');

        $this->app();
    }

    protected function tearDown(): void
    {
        /** @var ConnectionInterface $connection */
        $connection = $this->app()->getContainer()->make(ConnectionInterface::class);
        $schema = $connection->getSchemaBuilder();

        $schema->dropIfExists('money_rewards');
        $schema->dropIfExists('money_to_all');

        // Clean up DML rows explicitly because Schema DDL implicitly commits in MySQL before parent::tearDown() rolls back.
        $connection->table('huoxin_money_rewards')->where('id', 7)->delete();
        $connection->table('huoxin_money_to_all')->where('id', 42)->delete();
        $connection->table('settings')->whereIn('key', [
            'money-rewards.preselection',
            'money-rewards.createMoneyByDefault',
            'huoxin-money-reward.preselection',
            'huoxin-money-reward.create_money_by_default',
        ])->delete();
        $connection->table('group_permission')->where('group_id', 3)->whereIn('permission', [
            'discussion.rewardPostsWithMoney',
            'tag2.discussion.rewardPostsWithMoney',
            'money-rewards.seeMoneyRewardHistory',
            'discussion.huoxin-money-reward.rewardPostsWithMoney',
            'tag2.discussion.huoxin-money-reward.rewardPostsWithMoney',
            'huoxin-money-reward.seeMoneyRewardHistory',
        ])->delete();

        try {
            parent::tearDown();
        } catch (Exception) {
            // DDL statements auto-commit in MySQL, so parent rollBack() may throw.
        }
    }

    #[Test]
    public function it_migrates_legacy_tables_settings_and_permissions_without_data_loss(): void
    {
        /** @var ConnectionInterface $connection */
        $connection = $this->app()->getContainer()->make(ConnectionInterface::class);
        $schema = $connection->getSchemaBuilder();

        $schema->dropIfExists('money_rewards');
        $schema->dropIfExists('money_to_all');

        $schema->create('money_rewards', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('post_id')->nullable();
            $table->unsignedInteger('giver_user_id')->nullable();
            $table->unsignedInteger('receiver_user_id')->nullable();
            $table->float('amount');
            $table->boolean('new_money')->default(false);
            $table->text('comment');
            $table->timestamps();
        });

        $schema->create('money_to_all', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->float('amount');
            $table->timestamps();
        });

        $now = Carbon::now()->toDateTimeString();

        $connection->table('money_rewards')->insert([
            'id' => 7,
            'post_id' => null,
            'giver_user_id' => 1,
            'receiver_user_id' => 1,
            'amount' => 12.5,
            'new_money' => 1,
            'comment' => 'Legacy reward',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $connection->table('money_to_all')->insert([
            'id' => 42,
            'user_id' => 1,
            'amount' => 100,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $connection->table('settings')->insertOrIgnore([
            ['key' => 'money-rewards.preselection', 'value' => '5,10'],
            ['key' => 'money-rewards.createMoneyByDefault', 'value' => '1'],
        ]);

        $connection->table('group_permission')->insertOrIgnore([
            ['group_id' => 3, 'permission' => 'discussion.rewardPostsWithMoney'],
            ['group_id' => 3, 'permission' => 'tag2.discussion.rewardPostsWithMoney'],
            ['group_id' => 3, 'permission' => 'money-rewards.seeMoneyRewardHistory'],
        ]);

        $migration = require __DIR__.'/../../migrations/2026_12_13_000002_migrate_legacy_money_rewards_data.php';
        $migration['up']($schema);

        $migratedReward = $connection->table('huoxin_money_rewards')->where('id', 7)->first();
        $migratedBulk = $connection->table('huoxin_money_to_all')->where('id', 42)->first();

        $this->assertNotNull($migratedReward);
        $this->assertSame('Legacy reward', $migratedReward->comment);
        $this->assertEquals(12.5, (float) $migratedReward->amount);

        $this->assertNotNull($migratedBulk);
        $this->assertEquals(100.0, (float) $migratedBulk->amount);

        $this->assertSame(
            '5,10',
            $connection->table('settings')->where('key', 'huoxin-money-reward.preselection')->value('value')
        );
        $this->assertSame(
            '1',
            $connection->table('settings')->where('key', 'huoxin-money-reward.create_money_by_default')->value('value')
        );

        $this->assertTrue(
            $connection->table('group_permission')
                ->where('group_id', 3)
                ->where('permission', 'discussion.huoxin-money-reward.rewardPostsWithMoney')
                ->exists()
        );
        $this->assertTrue(
            $connection->table('group_permission')
                ->where('group_id', 3)
                ->where('permission', 'tag2.discussion.huoxin-money-reward.rewardPostsWithMoney')
                ->exists()
        );
        $this->assertTrue(
            $connection->table('group_permission')
                ->where('group_id', 3)
                ->where('permission', 'huoxin-money-reward.seeMoneyRewardHistory')
                ->exists()
        );
    }
}
