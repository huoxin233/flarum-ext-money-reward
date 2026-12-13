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
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;
use Huoxin\MoneyReward\Support\RewardConfig;

class PostPolicy extends AbstractPolicy
{
    public function __construct(
        protected SettingsRepositoryInterface $settings
    ) {
    }

    public function rewardWithMoney(User $actor, Post $post): bool
    {
        if (
            ! ($post instanceof CommentPost)
            || ! $post->user_id
            || $post->user_id === $actor->id
            || $post->hidden_at !== null
        ) {
            return false;
        }

        $allowPrivate = (bool) $this->settings->get('huoxin-money-reward.reward_private_posts', false);

        if (! $allowPrivate && ($post->is_private || $post->discussion?->is_private)) {
            return false;
        }

        if (
            RewardConfig::preselection($this->settings) === []
            && ! $actor->hasPermission('huoxin-money-reward.customAmounts')
        ) {
            return false;
        }

        return $actor->can('huoxin-money-reward.rewardPostsWithMoney', $post->discussion);
    }
}
