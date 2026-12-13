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

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Flarum\Database\Eloquent\Collection;
use Flarum\Discussion\Discussion;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Post\Post;
use Flarum\Post\PostRepository;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use Huoxin\MoneyReward\Event\PostRewarded;
use Huoxin\MoneyReward\Model\Reward;
use Huoxin\MoneyReward\Service\MoneyTransferService;
use Huoxin\MoneyReward\Support\RewardConfig;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Tobyz\JsonApiServer\Context as OriginalContext;

/**
 * @extends Resource\AbstractDatabaseResource<Reward>
 */
class RewardResource extends Resource\AbstractDatabaseResource
{
    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected PostRepository $posts,
        protected Factory $validation,
        protected TranslatorInterface $translator,
        protected MoneyTransferService $transfers,
        protected Dispatcher $events
    ) {
    }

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
        $actor = $context->getActor();

        if ($context->listing(self::class) && Arr::get($context->request->getQueryParams(), 'filter.user') === null) {
            if ($actor->isGuest() || ! $actor->can('seeMoneyRewardHistory', $actor)) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where(function (Builder $sub) use ($actor): void {
                $sub->where('giver_user_id', $actor->id)
                    ->orWhere('receiver_user_id', $actor->id);
            });
        }
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->defaultInclude(['post.discussion', 'giver', 'receiver'])
                ->eagerLoad([
                    'post.discussion.state',
                    'giver.groups',
                    'receiver.groups',
                ])
                ->defaultSort('-createdAt')
                ->paginate()
                ->after(function (Context $context, mixed $data): mixed {
                    if (is_array($data) && $data === []) {
                        return Collection::make();
                    }

                    $items = is_object($data) && method_exists($data, 'getResults') ? $data->getResults() : $data;

                    if (! is_iterable($items)) {
                        return $data;
                    }

                    $rewards = [];
                    $postIds = [];

                    foreach ($items as $item) {
                        if ($item instanceof Reward) {
                            $rewards[] = $item;

                            if ($item->post_id !== null) {
                                $postIds[] = (int) $item->post_id;
                            }
                        }
                    }

                    $postIds = array_values(array_unique($postIds));
                    $actor = $context->getActor();

                    if ($actor->hasPermission('huoxin-money-reward.auditPrivateRewards')) {
                        $with = (new Discussion())->isRelation('tags')
                            ? ['discussion.state', 'discussion.tags']
                            : ['discussion.state'];

                        $posts = $postIds !== []
                            ? Post::query()->with($with)->whereIn('id', $postIds)->get()->keyBy('id')
                            : Collection::make();

                        foreach ($rewards as $reward) {
                            if ($reward->post_id === null) {
                                continue;
                            }

                            $post = $posts->get((int) $reward->post_id);

                            if ($post instanceof Post) {
                                $reward->setRelation('post', $post);
                            } else {
                                $reward->setRelation('post', null);
                                $reward->setAttribute('post_redacted', true);
                            }
                        }

                        return $data;
                    }

                    $visibleMap = $postIds !== []
                        ? array_flip($this->posts->filterVisibleIds($postIds, $actor))
                        : [];

                    foreach ($rewards as $reward) {
                        if ($reward->post_id !== null && ! isset($visibleMap[(int) $reward->post_id])) {
                            $reward->setRelation('post', null);
                            $reward->setAttribute('post_redacted', true);
                        }
                    }

                    return $data;
                }),
            Endpoint\Create::make()
                ->authenticated()
                ->defaultInclude(['post', 'post.moneyRewards.giver', 'giver', 'receiver']),
        ];
    }

    public function fields(): array
    {
        return [
            Schema\Number::make('amount')
                ->requiredOnCreate()
                ->writableOnCreate()
                ->set(function (Reward $reward, mixed $value): void {
                    $reward->amount = floatval($value);
                }),
            Schema\Boolean::make('newMoney')
                ->property('new_money'),
            Schema\Boolean::make('createMoney')
                ->hidden()
                ->writableOnCreate()
                ->set(function (Reward $reward, bool $value, Context $context): void {
                    if ($value) {
                        $context->getActor()->assertCan('huoxin-money-reward.createMoney');
                    }

                    $reward->new_money = $value;
                }),
            Schema\Boolean::make('postRedacted')
                ->get(fn (Reward $reward): bool => (bool) $reward->getAttribute('post_redacted')),
            Schema\Str::make('comment')
                ->nullable()
                ->maxLength(20000)
                ->writableOnCreate()
                ->get(fn (Reward $reward): ?string => $reward->getAttribute('post_redacted') ? null : $reward->comment)
                ->set(function (Reward $reward, ?string $value): void {
                    $reward->comment = $value !== null && $value !== '' ? $value : null;
                }),
            Schema\DateTime::make('createdAt')
                ->property('created_at'),

            Schema\Relationship\ToOne::make('post')
                ->type('posts')
                ->includable()
                ->nullable()
                ->requiredOnCreate()
                ->writableOnCreate()
                ->set(function (Reward $reward, ?Post $post, Context $context): void {
                    if ($post === null) {
                        return;
                    }

                    $actor = $context->getActor();
                    $actor->assertCan('rewardWithMoney', $post);

                    $reward->post()->associate($post);
                    $reward->giver()->associate($actor);
                    $reward->receiver()->associate($post->user);
                }),
            Schema\Relationship\ToOne::make('giver')
                ->type('users')
                ->includable()
                ->nullable(),
            Schema\Relationship\ToOne::make('receiver')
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

    public function create(object $model, OriginalContext $context): object
    {
        /** @var Reward $reward */
        $reward = $model;
        $actor = $context->getActor();
        $post = $reward->post;

        if (! $post instanceof Post) {
            throw new ValidationException(['post' => 'Invalid post.']);
        }

        $amount = (float) $reward->amount;

        $this->validation->make([
            'amount' => $amount,
        ], [
            'amount' => 'required|numeric|gt:0',
        ])->validate();

        $this->validateAmount($amount, $actor);

        $createMoney = (bool) $reward->new_money;
        $recipient = $post->user;

        if ($createMoney) {
            $actor->assertCan('huoxin-money-reward.createMoney');
        } elseif ((float) $actor->getAttribute('money') < $amount) {
            throw new ValidationException([
                'amount' => $this->translator->trans('huoxin-money-reward.api.error.notEnoughFunds'),
            ]);
        }

        $transferred = $this->transfers->transferPostReward(
            $actor,
            $recipient,
            $amount,
            $createMoney,
            [
                'postNumber' => (int) $post->number,
                'discussionId' => (int) $post->discussion_id,
                'postLinkHref' => '/d/'.$post->discussion_id.'/'.$post->number,
                'giverUsername' => (string) $actor->username,
                'receiverUsername' => (string) ($recipient->username ?? ''),
            ],
            function (?User $lockedActor, User $lockedRecipient) use ($reward, $post, $actor): void {
                $reward->post()->associate($post);
                $reward->giver()->associate($lockedActor ?? $actor);
                $reward->receiver()->associate($lockedRecipient);
                $reward->save();
            }
        );

        if (! $transferred) {
            throw new ValidationException([
                'amount' => $this->translator->trans('huoxin-money-reward.api.error.notEnoughFunds'),
            ]);
        }

        $this->events->dispatch(new PostRewarded(
            $reward,
            $post,
            $actor,
            $recipient,
            $amount,
            $createMoney
        ));

        return $reward;
    }

    protected function validateAmount(float $amount, User $actor): void
    {
        $preselection = RewardConfig::preselection($this->settings);

        if ($preselection !== [] && in_array($amount, array_map('floatval', $preselection), true)) {
            return;
        }

        if (! $actor->hasPermission('huoxin-money-reward.customAmounts')) {
            $this->validation->make([
                'amount' => $amount,
            ], [
                'amount' => 'required|numeric|in:'.implode(',', $preselection),
            ])->validate();

            return;
        }

        $validationRules = [
            'required',
            'numeric',
            'gt:0',
            'min:'.(max(0, (float) $this->settings->get('huoxin-money-reward.min'))),
            function (string $attribute, mixed $value, callable $fail): void {
                $maxDecimals = max(0, (int) $this->settings->get('huoxin-money-reward.decimals'));
                // https://stackoverflow.com/a/60638478
                $decimalsCount = (int) strpos(strrev((string) $value), '.');

                if ($decimalsCount > $maxDecimals) {
                    $fail($this->translator->trans('huoxin-money-reward.api.error.decimals', [
                        '{decimals}' => $maxDecimals,
                    ]));
                }
            },
        ];

        if ($max = $this->settings->get('huoxin-money-reward.max')) {
            $validationRules[] = "max:$max";
        }

        $this->validation->make([
            'amount' => $amount,
        ], [
            'amount' => $validationRules,
        ])->validate();
    }
}
