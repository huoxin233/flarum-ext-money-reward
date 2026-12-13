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

namespace Huoxin\MoneyReward\Api;

use Flarum\Api\Serializer\BasicPostSerializer;
use Flarum\Post\Post;

class PostAttributes
{
    /**
     * @return array<string, mixed>
     */
    public function __invoke(BasicPostSerializer $serializer, Post $post): array
    {
        if ($serializer->getActor()->can('rewardWithMoney', $post)) {
            return [
                'rewardWithMoney' => true,
            ];
        }

        return [];
    }
}
