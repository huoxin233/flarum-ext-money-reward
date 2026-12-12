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

namespace Huoxin\MoneyReward\Access;

use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;

class UserPolicy extends AbstractPolicy
{
    public function seeMoneyRewardHistory(User $actor, User $user): bool
    {
        return $actor->id === $user->id || $actor->hasPermission('huoxin-money-reward.seeMoneyRewardHistory');
    }
}
