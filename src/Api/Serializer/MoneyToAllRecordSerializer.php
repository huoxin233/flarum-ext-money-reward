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

/**
 * @TODO: Remove this in favor of one of the API resource classes that were added.
 *      Or extend an existing API Resource to add this to.
 *      Or use a vanilla RequestHandlerInterface controller.
 *      @link https://docs.flarum.org/2.x/extend/api#endpoints
 */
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
