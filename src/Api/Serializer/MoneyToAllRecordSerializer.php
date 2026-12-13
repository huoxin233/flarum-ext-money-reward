<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\MoneyReward\Api\Serializer;

use Flarum\Api\Serializer\AbstractSerializer;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;

class MoneyToAllRecordSerializer extends AbstractSerializer
{
    protected $type = 'moneyToAll';

    /**
     * @param MoneyToAllRecord|array<string, mixed> $model
     * @return array<string, mixed>
     */
    protected function getDefaultAttributes($model): array
    {
        return [];
    }
}
