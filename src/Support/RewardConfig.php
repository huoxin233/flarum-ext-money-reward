<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\MoneyReward\Support;

use Flarum\Settings\SettingsRepositoryInterface;

class RewardConfig
{
    /**
     * Parse positive numeric preselection amounts from settings.
     *
     * @return string[]
     */
    public static function preselection(SettingsRepositoryInterface $settings): array
    {
        $raw = (string) $settings->get('huoxin-money-reward.preselection', '');

        return array_values(array_filter(
            array_map('trim', explode(',', $raw)),
            fn (string $value): bool => $value !== '' && is_numeric($value) && (float) $value > 0
        ));
    }
}
