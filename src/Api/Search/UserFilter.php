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

use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\Filter\FilterInterface;
use Flarum\Search\SearchState;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * @implements FilterInterface<DatabaseSearchState>
 */
class UserFilter implements FilterInterface
{
    public function getFilterKey(): string
    {
        return 'user';
    }

    public function filter(SearchState $state, array|string $value, bool $negate): void
    {
        $actor = $state->getActor();
        $userId = is_array($value) ? (int) reset($value) : (int) $value;

        /** @var User $user */
        $user = User::query()->whereVisibleTo($actor)->findOrFail($userId);

        $actor->assertCan('seeMoneyRewardHistory', $user);

        $method = $negate ? 'whereNot' : 'where';

        $state->getQuery()->{$method}(function (Builder $query) use ($user): void {
            $query->where('giver_user_id', $user->id)
                ->orWhere('receiver_user_id', $user->id);
        });
    }
}
