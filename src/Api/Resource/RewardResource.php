<?php

namespace Huoxin\MoneyReward\Api\Resource;

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Huoxin\MoneyReward\Model\Reward;
use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context as OriginalContext;

/**
 * @extends Resource\AbstractDatabaseResource<Reward>
 */
class RewardResource extends Resource\AbstractDatabaseResource
{
    public function type(): string
    {
        return 'money-reward';
    }

    public function model(): string
    {
        return Reward::class;
    }

    public function scope(Builder $query, OriginalContext $context): void
    {
        $query->whereVisibleTo($context->getActor());
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Create::make()
                ->can('createReward'),
        ];
    }

    public function fields(): array
    {
        return [

            /**
             * @TODO migrate logic from old serializer and controllers to this API Resource.
             * @see https://docs.flarum.org/2.x/extend/api#api-resources
             */

            // Example:
            Schema\Str::make('name')
                ->requiredOnCreate()
                ->minLength(3)
                ->maxLength(255)
                ->writable(),


            Schema\Relationship\ToOne::make('post')
                ->includable()
                // ->inverse('?') // the inverse relationship name if any.
                ->type('posts'), // the serialized type of this relation (type of the relation model's API resource).
            Schema\Relationship\ToOne::make('giver')
                ->includable()
                // ->inverse('?') // the inverse relationship name if any.
                ->type('givers'), // the serialized type of this relation (type of the relation model's API resource).
            Schema\Relationship\ToOne::make('receiver')
                ->includable()
                // ->inverse('?') // the inverse relationship name if any.
                ->type('receivers'), // the serialized type of this relation (type of the relation model's API resource).
            Schema\Relationship\ToOne::make('fullGiver')
                ->includable()
                // ->inverse('?') // the inverse relationship name if any.
                ->type('fullGivers'), // the serialized type of this relation (type of the relation model's API resource).
            Schema\Relationship\ToOne::make('fullReceiver')
                ->includable()
                // ->inverse('?') // the inverse relationship name if any.
                ->type('fullReceivers'), // the serialized type of this relation (type of the relation model's API resource).
        ];
    }

    public function sorts(): array
    {
        return [
            // SortColumn::make('createdAt'),
        ];
    }
}
