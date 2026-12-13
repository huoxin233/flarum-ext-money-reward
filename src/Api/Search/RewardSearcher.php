<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\MoneyReward\Api\Search;

use Flarum\Search\Database\AbstractSearcher;
use Flarum\User\User;
use Huoxin\MoneyReward\Model\Reward;
use Illuminate\Database\Eloquent\Builder;

class RewardSearcher extends AbstractSearcher
{
    public function getQuery(User $actor): Builder
    {
        return Reward::query();
    }
}
