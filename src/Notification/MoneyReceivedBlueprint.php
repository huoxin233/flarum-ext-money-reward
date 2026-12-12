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

namespace Huoxin\MoneyReward\Notification;

use Flarum\Notification\Blueprint\BlueprintInterface;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;

class MoneyReceivedBlueprint implements BlueprintInterface
{
    public function __construct(
        protected MoneyToAllRecord $record,
        protected float $amount,
        protected ?string $message = null
    ) {
    }

    public function getFromUser()
    {
        return null;
    }

    public function getSubject()
    {
        return $this->record;
    }

    public function getData()
    {
        return [
            'amount' => $this->amount,
            'message' => $this->message,
        ];
    }

    public static function getType()
    {
        return 'moneyToAll';
    }

    public static function getSubjectModel()
    {
        return MoneyToAllRecord::class;
    }
}
