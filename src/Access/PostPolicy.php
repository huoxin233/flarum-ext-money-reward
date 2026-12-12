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

use Flarum\Post\CommentPost;
use Flarum\Post\Post;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;

class PostPolicy extends AbstractPolicy
{
    public function rewardWithMoney(User $actor, Post $post): bool
    {
        return ($post instanceof CommentPost) // Only text posts
            && $post->user_id // Cannot reward anonymous posts or by deleted users
            && $post->user_id !== $actor->id // Cannot reward yourself
            && $actor->can('huoxinRewardPostsWithMoney', $post->discussion);
    }
}
