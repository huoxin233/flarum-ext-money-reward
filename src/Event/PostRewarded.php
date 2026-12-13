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

use Flarum\Post\Post;
use Flarum\User\User;
use Huoxin\MoneyReward\Model\Reward;

class PostRewarded
{
    public function __construct(
        public Reward $reward,
        public Post $post,
        public User $actor,
        public ?User $recipient,
        public float $amount,
        public bool $createMoney
    ) {
    }
}
