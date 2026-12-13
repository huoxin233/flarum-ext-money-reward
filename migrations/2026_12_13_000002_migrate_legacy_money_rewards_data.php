<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $db = $schema->getConnection();

        $copyTableRows = function (string $sourceTable, string $targetTable, array $columns) use ($schema, $db): void {
            if (! $schema->hasTable($sourceTable) || ! $schema->hasTable($targetTable)) {
                return;
            }

            if ($db->table($targetTable)->count() > 0) {
                return;
            }

            $db->table($sourceTable)
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($db, $targetTable, $columns): void {
                    $batch = [];

                    foreach ($rows as $row) {
                        $record = [];

                        foreach ($columns as $column) {
                            $record[$column] = $row->{$column};
                        }

                        $batch[] = $record;
                    }

                    if ($batch !== []) {
                        $db->table($targetTable)->insert($batch);
                    }
                });

            if ($db->getDriverName() === 'pgsql') {
                $prefixedTarget = $db->getTablePrefix().$targetTable;
                $db->statement(
                    "SELECT setval(pg_get_serial_sequence(?, 'id'), COALESCE((SELECT MAX(id) FROM {$prefixedTarget}), 1), true)",
                    [$prefixedTarget]
                );
            }
        };

        $db->transaction(function () use ($schema, $db, $copyTableRows): void {
            $copyTableRows('money_rewards', 'huoxin_money_rewards', [
                'id',
                'post_id',
                'giver_user_id',
                'receiver_user_id',
                'amount',
                'new_money',
                'comment',
                'created_at',
                'updated_at',
            ]);

            $copyTableRows('money_to_all', 'huoxin_money_to_all', [
                'id',
                'user_id',
                'amount',
                'created_at',
                'updated_at',
            ]);

            if ($schema->hasTable('settings')) {
                $settingsMap = [
                    'money-rewards.createMoneyByDefault' => 'huoxin-money-reward.create_money_by_default',
                    'money-rewards.preselection' => 'huoxin-money-reward.preselection',
                    'money-rewards.min' => 'huoxin-money-reward.min',
                    'money-rewards.max' => 'huoxin-money-reward.max',
                    'money-rewards.decimals' => 'huoxin-money-reward.decimals',
                ];

                foreach ($settingsMap as $oldKey => $newKey) {
                    $oldSetting = $db->table('settings')->where('key', $oldKey)->first();

                    if ($oldSetting !== null && ! $db->table('settings')->where('key', $newKey)->exists()) {
                        $db->table('settings')->insert([
                            'key' => $newKey,
                            'value' => $oldSetting->value,
                        ]);
                    }
                }
            }

            if ($schema->hasTable('group_permission')) {
                $permissionsMap = [
                    'money-rewards.seeMoneyRewardHistory' => 'huoxin-money-reward.seeMoneyRewardHistory',
                    'discussion.rewardPostsWithMoney' => 'discussion.huoxin-money-reward.rewardPostsWithMoney',
                    'money-rewards.customAmounts' => 'huoxin-money-reward.customAmounts',
                    'money-rewards.createMoney' => 'huoxin-money-reward.createMoney',
                ];

                $copyPermission = function (int|string $groupId, string $newPermission) use ($db): void {
                    $exists = $db->table('group_permission')
                        ->where('group_id', $groupId)
                        ->where('permission', $newPermission)
                        ->exists();

                    if (! $exists) {
                        $db->table('group_permission')->insert([
                            'group_id' => $groupId,
                            'permission' => $newPermission,
                        ]);
                    }
                };

                foreach ($permissionsMap as $oldPermission => $newPermission) {
                    $legacyRows = $db->table('group_permission')
                        ->where('permission', $oldPermission)
                        ->get();

                    foreach ($legacyRows as $row) {
                        $copyPermission($row->group_id, $newPermission);
                    }
                }

                $tagLegacyRows = $db->table('group_permission')
                    ->where('permission', 'like', 'tag%.discussion.rewardPostsWithMoney')
                    ->get();

                foreach ($tagLegacyRows as $row) {
                    if (preg_match('/^(tag\d+\.)discussion\.rewardPostsWithMoney$/', (string) $row->permission, $matches)) {
                        $copyPermission($row->group_id, $matches[1].'discussion.huoxin-money-reward.rewardPostsWithMoney');
                    }
                }
            }
        });
    },
    'down' => function (Builder $schema) {
        // Legacy data migration is intentionally non-destructive on rollback.
    },
];
