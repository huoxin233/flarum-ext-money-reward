<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\MoneyReward\Tests\unit;

use Flarum\Settings\SettingsRepositoryInterface;
use Huoxin\MoneyReward\Support\RewardConfig;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class RewardConfigTest extends TestCase
{
    private function makeSettings(?string $preselection): SettingsRepositoryInterface
    {
        return new class($preselection) implements SettingsRepositoryInterface {
            public function __construct(private ?string $preselection)
            {
            }

            public function all(): array
            {
                return [];
            }

            public function get(string $key, mixed $default = null): mixed
            {
                return $key === 'huoxin-money-reward.preselection' ? $this->preselection : $default;
            }

            public function set(string $key, mixed $value): void
            {
            }

            public function delete(string $keyLike): void
            {
            }
        };
    }

    #[Test]
    public function it_returns_empty_array_when_preselection_is_blank(): void
    {
        $this->assertSame([], RewardConfig::preselection($this->makeSettings(null)));
        $this->assertSame([], RewardConfig::preselection($this->makeSettings('')));
        $this->assertSame([], RewardConfig::preselection($this->makeSettings(' , , ')));
    }

    #[Test]
    public function it_trims_and_filters_positive_numeric_preselections(): void
    {
        $settings = $this->makeSettings(' 5, 10, 0, -3, abc, 2.5 , ');

        $this->assertSame(['5', '10', '2.5'], RewardConfig::preselection($settings));
    }
}
