<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\MoneyReward\Event;

use Flarum\User\User;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;

class BulkMoneySent
{
    /**
     * @param int[] $groupIds
     * @param int[] $userIds
     */
    public function __construct(
        public MoneyToAllRecord $record,
        public User $actor,
        public float $amount,
        public int $userCount,
        public bool $notify,
        public bool $includeSuspended,
        public ?string $lastActivity = null,
        public string $targetType = 'all',
        public array $groupIds = [],
        public array $userIds = [],
        public string $filterQuery = ''
    ) {
    }
}
