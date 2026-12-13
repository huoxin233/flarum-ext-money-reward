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

namespace Huoxin\MoneyReward\Model;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

class RewardFactory extends Factory
{
    public function definition(): array
    {
        return [
            'post_id' => null,
            'giver_user_id' => null,
            'receiver_user_id' => null,
            'amount' => 0,
            'new_money' => false,
            'comment' => null,
            'created_at' => Carbon::now(),
            'updated_at' => null,
        ];
    }
}
