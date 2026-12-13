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

namespace Huoxin\MoneyReward;

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Resource\ForumResource;
use Flarum\Api\Resource\PostResource;
use Flarum\Api\Resource\UserResource;
use Flarum\Api\Schema;
use Flarum\Extend;
use Flarum\Post\Post;
use Flarum\Search\Database\DatabaseSearchDriver;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use Huoxin\MoneyReward\Access\PostPolicy;
use Huoxin\MoneyReward\Access\UserPolicy;
use Huoxin\MoneyReward\Api\Controller\SendMoneyController;
use Huoxin\MoneyReward\Api\Resource\MoneyToAllRecordResource;
use Huoxin\MoneyReward\Api\Resource\RewardResource;
use Huoxin\MoneyReward\Api\Search\RewardSearcher;
use Huoxin\MoneyReward\Api\Search\UserFilter;
use Huoxin\MoneyReward\Event\BulkMoneySent;
use Huoxin\MoneyReward\Event\PostRewarded;
use Huoxin\MoneyReward\Model\Reward;
use Huoxin\MoneyReward\Notification\MoneyReceivedBlueprint;
use Huoxin\MoneyReward\Support\RewardConfig;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\Routes('api'))
        ->post('/money-reward/send-to-all', 'money-reward.send-to-all', SendMoneyController::class),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(fn () => [
            Schema\Arr::make('huoxinMoneyRewardPreselection')
                ->get(fn (): array => RewardConfig::preselection(resolve(SettingsRepositoryInterface::class))),
            Schema\Boolean::make('huoxinMoneyRewardCustomAmounts')
                ->visible(fn (mixed $forum, Context $context): bool => $context->getActor()->hasPermission('huoxin-money-reward.customAmounts'))
                ->get(fn (): bool => true),
            Schema\Number::make('huoxinMoneyRewardCustomAmountsMin')
                ->visible(fn (mixed $forum, Context $context): bool => $context->getActor()->hasPermission('huoxin-money-reward.customAmounts'))
                ->get(fn (): float => max(0, (float) resolve(SettingsRepositoryInterface::class)->get('huoxin-money-reward.min'))),
            Schema\Number::make('huoxinMoneyRewardCustomAmountsMax')
                ->nullable()
                ->visible(fn (mixed $forum, Context $context): bool => $context->getActor()->hasPermission('huoxin-money-reward.customAmounts'))
                ->get(fn (): ?float => ((float) resolve(SettingsRepositoryInterface::class)->get('huoxin-money-reward.max')) ?: null),
            Schema\Integer::make('huoxinMoneyRewardCustomAmountsDecimals')
                ->visible(fn (mixed $forum, Context $context): bool => $context->getActor()->hasPermission('huoxin-money-reward.customAmounts'))
                ->get(fn (): int => max(0, (int) resolve(SettingsRepositoryInterface::class)->get('huoxin-money-reward.decimals'))),
            Schema\Boolean::make('huoxinMoneyRewardCreateMoney')
                ->visible(fn (mixed $forum, Context $context): bool => $context->getActor()->hasPermission('huoxin-money-reward.createMoney'))
                ->get(fn (): bool => true),
        ]),

    (new Extend\ApiResource(PostResource::class))
        ->fields(fn () => [
            Schema\Boolean::make('rewardWithMoney')
                ->get(fn (Post $post, Context $context): bool => $context->getActor()->can('rewardWithMoney', $post)),
            Schema\Relationship\ToMany::make('moneyRewards')
                ->type('money-reward')
                ->includable(),
        ])
        ->endpoint(['index', 'show', 'create', 'update'], fn (Endpoint\Index|Endpoint\Show|Endpoint\Create|Endpoint\Update $endpoint) => $endpoint
            ->addDefaultInclude(['moneyRewards.giver'])
            ->eagerLoad(['moneyRewards.giver.groups'])),

    (new Extend\ApiResource(DiscussionResource::class))
        ->endpoint(['show', 'create'], fn (Endpoint\Show|Endpoint\Create $endpoint) => $endpoint
            ->addDefaultInclude(['firstPost.moneyRewards.giver', 'lastPost.moneyRewards.giver'])
            ->eagerLoadWhenIncluded([
                'firstPost' => ['firstPost.moneyRewards.giver.groups'],
                'lastPost' => ['lastPost.moneyRewards.giver.groups'],
            ]))
        ->endpoint('index', fn (Endpoint\Index $endpoint) => $endpoint
            ->eagerLoadWhenIncluded([
                'firstPost' => ['firstPost.moneyRewards', 'firstPost.moneyRewards.giver.groups'],
                'lastPost' => ['lastPost.moneyRewards', 'lastPost.moneyRewards.giver.groups'],
            ])),

    (new Extend\ApiResource(UserResource::class))
        ->fields(fn () => [
            Schema\Boolean::make('canSeeMoneyRewardHistory')
                ->get(fn (User $user, Context $context): bool => $context->getActor()->can('seeMoneyRewardHistory', $user)),
        ]),

    new Extend\ApiResource(MoneyToAllRecordResource::class),
    new Extend\ApiResource(RewardResource::class),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addSearcher(Reward::class, RewardSearcher::class)
        ->addFilter(RewardSearcher::class, UserFilter::class),

    (new Extend\Policy())
        ->modelPolicy(Post::class, PostPolicy::class)
        ->modelPolicy(User::class, UserPolicy::class),

    (new Extend\Model(Post::class))
        ->hasMany('moneyRewards', Reward::class, 'post_id'),

    (new Extend\Settings())
        ->serializeToForum('huoxinMoneyRewardCreateMoneyByDefault', 'huoxin-money-reward.create_money_by_default', 'boolval')
        ->default('huoxin-money-reward.create_money_by_default', false)
        ->default('huoxin-money-reward.reward_private_posts', false)
        ->default('huoxin-money-reward.preselection', '')
        ->default('huoxin-money-reward.min', 0)
        ->default('huoxin-money-reward.max', 0)
        ->default('huoxin-money-reward.decimals', 0),

    (new Extend\Notification())
        ->type(MoneyReceivedBlueprint::class, ['alert']),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-tags', fn (): array => [
            (new Extend\ApiResource(RewardResource::class))
                ->endpoint('index', fn (Endpoint\Index $endpoint) => $endpoint
                    ->eagerLoadWhenIncluded(['post.discussion' => ['post.discussion.tags']])),
        ]),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-audit', function (): array {
            if (! class_exists(\Flarum\Audit\Extend\Audit::class)) {
                return [];
            }

            return [
                (new \Flarum\Audit\Extend\Audit())
                    ->listen(BulkMoneySent::class, 'money_reward.bulk_sent', function (BulkMoneySent $event): array {
                        return array_filter([
                            'amount' => $event->amount,
                            'user_count' => $event->userCount,
                            'notify' => $event->notify,
                            'include_suspended' => $event->includeSuspended,
                            'last_activity' => $event->lastActivity,
                            'target_type' => $event->targetType,
                            'group_ids' => $event->groupIds !== [] ? $event->groupIds : null,
                            'user_ids' => $event->userIds !== [] ? $event->userIds : null,
                            'filter_query' => $event->filterQuery !== '' ? $event->filterQuery : null,
                        ], fn ($value): bool => $value !== null);
                    })
                    ->listen(PostRewarded::class, 'money_reward.post_reward_created', function (PostRewarded $event): ?array {
                        if (! $event->createMoney) {
                            return null;
                        }

                        return array_filter([
                            'discussion_id' => $event->post->discussion_id,
                            'post_id' => $event->post->id,
                            'user_id' => $event->recipient?->id,
                            'amount' => $event->amount,
                        ], fn ($value): bool => $value !== null);
                    }),
            ];
        }),
];
