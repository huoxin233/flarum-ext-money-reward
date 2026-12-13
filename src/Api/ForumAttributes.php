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

use Flarum\Api\Serializer\ForumSerializer;
use Flarum\Settings\SettingsRepositoryInterface;
use Huoxin\MoneyReward\Support\RewardConfig;

class ForumAttributes
{
    public function __construct(
        protected SettingsRepositoryInterface $settings
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function __invoke(ForumSerializer $serializer): array
    {
        $attributes = [
            'huoxinMoneyRewardPreselection' => RewardConfig::preselection($this->settings),
        ];

        if ($serializer->getActor()->hasPermission('huoxin-money-reward.customAmounts')) {
            $attributes['huoxinMoneyRewardCustomAmounts'] = true;
            $attributes['huoxinMoneyRewardCustomAmountsMin'] = max(0, (float) $this->settings->get('huoxin-money-reward.min'));
            $attributes['huoxinMoneyRewardCustomAmountsMax'] = ((float) $this->settings->get('huoxin-money-reward.max')) ?: null;
            $attributes['huoxinMoneyRewardCustomAmountsDecimals'] = max(0, (int) $this->settings->get('huoxin-money-reward.decimals'));
        }

        if ($serializer->getActor()->hasPermission('huoxin-money-reward.createMoney')) {
            $attributes['huoxinMoneyRewardCreateMoney'] = true;
        }

        return $attributes;
    }
}
