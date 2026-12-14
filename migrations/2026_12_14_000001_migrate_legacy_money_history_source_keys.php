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
        if (
            ! $schema->hasTable('user_money_history')
            || ! $schema->hasColumn('user_money_history', 'source_key')
        ) {
            return;
        }

        $db = $schema->getConnection();
        $hasSourceParams = $schema->hasColumn('user_money_history', 'source_params');

        $sourceKeyMap = [
            'clarkwinkelmann-money-rewards.forum.money-history.sent' => 'huoxin-money-reward.forum.money-history.sent',
            'clarkwinkelmann-money-rewards.forum.money-history.received' => 'huoxin-money-reward.forum.money-history.received',
            'clarkwinkelmann-money-to-all.forum.money-history.money_received' => 'huoxin-money-reward.forum.money-history.money_received',
        ];

        $rewardKeys = [
            'clarkwinkelmann-money-rewards.forum.money-history.sent',
            'clarkwinkelmann-money-rewards.forum.money-history.received',
        ];

        $db->transaction(function () use ($db, $sourceKeyMap, $rewardKeys, $hasSourceParams): void {
            $db->table('user_money_history')
                ->whereIn('source_key', array_keys($sourceKeyMap))
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($db, $sourceKeyMap, $rewardKeys, $hasSourceParams): void {
                    foreach ($rows as $row) {
                        $newKey = $sourceKeyMap[$row->source_key] ?? null;

                        if ($newKey === null) {
                            continue;
                        }

                        $update = ['source_key' => $newKey];

                        if (
                            $hasSourceParams
                            && in_array($row->source_key, $rewardKeys, true)
                            && is_string($row->source_params)
                            && $row->source_params !== ''
                        ) {
                            $params = json_decode($row->source_params, true);

                            if (
                                is_array($params)
                                && ! isset($params['discussionId'])
                                && isset($params['postLinkHref'])
                                && is_string($params['postLinkHref'])
                                && preg_match('#^/d/(\d+)#', $params['postLinkHref'], $matches)
                            ) {
                                $params['discussionId'] = (int) $matches[1];
                                $update['source_params'] = json_encode($params, JSON_UNESCAPED_UNICODE);
                            }
                        }

                        $db->table('user_money_history')
                            ->where('id', $row->id)
                            ->update($update);
                    }
                });
        });
    },
    'down' => function (Builder $schema) {
        // Legacy money history key migration is intentionally non-destructive on rollback.
    },
];
