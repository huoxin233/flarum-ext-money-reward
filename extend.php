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

use Flarum\Api\Controller\ListPostsController;
use Flarum\Api\Controller\ShowDiscussionController;
use Flarum\Api\Serializer\BasicPostSerializer;
use Flarum\Api\Serializer\BasicUserSerializer;
use Flarum\Api\Serializer\ForumSerializer;
use Flarum\Extend;
use Flarum\Post\Post;
use Flarum\User\User;
use Huoxin\MoneyReward\Access\PostPolicy;
use Huoxin\MoneyReward\Access\UserPolicy;
use Huoxin\MoneyReward\Api\Controller\CreateRewardController;
use Huoxin\MoneyReward\Api\Controller\ListUserRewardController;
use Huoxin\MoneyReward\Api\Controller\SendMoneyController;
use Huoxin\MoneyReward\Api\ForumAttributes;
use Huoxin\MoneyReward\Api\PostAttributes;
use Huoxin\MoneyReward\Api\Serializer\MoneyToAllRecordSerializer;
use Huoxin\MoneyReward\Api\Serializer\RewardSerializer;
use Huoxin\MoneyReward\Api\UserAttributes;
use Huoxin\MoneyReward\Event\BulkMoneySent;
use Huoxin\MoneyReward\Event\PostRewarded;
use Huoxin\MoneyReward\Model\Reward;
use Huoxin\MoneyReward\Notification\MoneyReceivedBlueprint;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\Routes('api'))
        ->post('/posts/{id}/money-reward', 'money-reward.create', CreateRewardController::class)
        ->get('/users/{id}/money-reward', 'money-reward.history', ListUserRewardController::class)
        ->post('/money-reward/send-to-all', 'money-reward.send-to-all', SendMoneyController::class),

    // @TODO: Replace with the new implementation https://docs.flarum.org/2.x/extend/api#extending-api-resources
    (new Extend\ApiSerializer(ForumSerializer::class))
        ->attributes(ForumAttributes::class),

    // @TODO: Replace with the new implementation https://docs.flarum.org/2.x/extend/api#extending-api-resources
    (new Extend\ApiSerializer(BasicPostSerializer::class))
        ->attributes(PostAttributes::class)
        ->hasMany('moneyRewards', RewardSerializer::class),

    // @TODO: Replace with the new implementation https://docs.flarum.org/2.x/extend/api#extending-api-resources
    (new Extend\ApiSerializer(BasicUserSerializer::class))
        ->attributes(UserAttributes::class),

    (new Extend\Policy())
        ->modelPolicy(Post::class, PostPolicy::class)
        ->modelPolicy(User::class, UserPolicy::class),

    (new Extend\Model(Post::class))
        ->hasMany('moneyRewards', Reward::class, 'post_id'),

    // @TODO: Replace with the new implementation https://docs.flarum.org/2.x/extend/api#extending-api-resources
    (new Extend\ApiController(ListPostsController::class))
        ->addInclude('moneyRewards.giver'),

    // @TODO: Replace with the new implementation https://docs.flarum.org/2.x/extend/api#extending-api-resources
    (new Extend\ApiController(ShowDiscussionController::class))
        ->addInclude('posts.moneyRewards.giver'),

    (new Extend\Settings())
        ->serializeToForum('huoxinMoneyRewardCreateMoneyByDefault', 'huoxin-money-reward.create_money_by_default', 'boolval', false)
        ->default('huoxin-money-reward.create_money_by_default', false)
        ->default('huoxin-money-reward.reward_private_posts', false)
        ->default('huoxin-money-reward.preselection', '')
        ->default('huoxin-money-reward.min', 0)
        ->default('huoxin-money-reward.max', 0)
        ->default('huoxin-money-reward.decimals', 0),

    (new Extend\Notification())
        ->type(MoneyReceivedBlueprint::class, ['alert']),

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
    new Extend\ApiResource(Api\Resource\MoneyToAllRecordResource::class),
    new Extend\ApiResource(Api\Resource\RewardResource::class),
];
