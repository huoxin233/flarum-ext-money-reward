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

namespace Huoxin\MoneyReward\Api\Resource;

use Flarum\Api\Endpoint;
use Flarum\Api\Resource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;
use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context as OriginalContext;

/**
 * @extends Resource\AbstractDatabaseResource<MoneyToAllRecord>
 */
class MoneyToAllRecordResource extends Resource\AbstractDatabaseResource
{
    public function type(): string
    {
        return 'moneyToAll';
    }

    public function model(): string
    {
        return MoneyToAllRecord::class;
    }

    public function scope(Builder $query, OriginalContext $context): void
    {
        if (! $context->getActor()->isAdmin()) {
            $query->whereRaw('1 = 0');
        }
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->can('administrate')
                ->defaultInclude(['user'])
                ->defaultSort('-createdAt')
                ->paginate(),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Number::make('amount'),
            Schema\DateTime::make('createdAt')->property('created_at'),

            Schema\Relationship\ToOne::make('user')
                ->type('users')
                ->includable()
                ->nullable(),
        ];
    }

    public function sorts(): array
    {
        return [
            SortColumn::make('createdAt'),
            SortColumn::make('id'),
        ];
    }
}
