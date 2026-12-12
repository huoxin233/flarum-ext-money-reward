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

class ForumAttributes
{
    public function __construct(
        protected SettingsRepositoryInterface $settings
    ) {
    }

    public function __invoke(ForumSerializer $serializer): array
    {
        $preselection = $this->settings->get('huoxin-money-reward.preselection');

        $attributes = [
            'huoxinMoneyRewardPreselection' => $preselection ? explode(',', $preselection) : [],
        ];

        if ($serializer->getActor()->hasPermission('huoxin-money-reward.customAmounts')) {
            $attributes['huoxinMoneyRewardCustomAmounts'] = true;
            $attributes['huoxinMoneyRewardCustomAmountsMin'] = max(0, (int) $this->settings->get('huoxin-money-reward.min'));
            $attributes['huoxinMoneyRewardCustomAmountsMax'] = ((int) $this->settings->get('huoxin-money-reward.max')) ?: null;
            $attributes['huoxinMoneyRewardCustomAmountsDecimals'] = max(0, (int) $this->settings->get('huoxin-money-reward.decimals'));
        }

        if ($serializer->getActor()->hasPermission('huoxin-money-reward.createMoney')) {
            $attributes['huoxinMoneyRewardCreateMoney'] = true;
        }

        return $attributes;
    }
}
