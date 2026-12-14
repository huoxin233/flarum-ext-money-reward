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

namespace Huoxin\MoneyReward\Api\Controller;

use Carbon\Carbon;
use Flarum\Extension\ExtensionManager;
use Flarum\Foundation\ValidationException;
use Flarum\Group\Group;
use Flarum\Http\RequestUtil;
use Flarum\Locale\TranslatorInterface;
use Flarum\Notification\NotificationSyncer;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\Filter\FilterManager;
use Flarum\User\Search\UserSearcher;
use Flarum\User\User;
use Huoxin\MoneyReward\Event\BulkMoneySent;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;
use Huoxin\MoneyReward\Notification\MoneyReceivedBlueprint;
use Huoxin\MoneyReward\Service\MoneyTransferService;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Laminas\Diactoros\Response\JsonResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class SendMoneyController implements RequestHandlerInterface
{
    public function __construct(
        protected MoneyTransferService $transfers,
        protected NotificationSyncer $notifications,
        protected Factory $validation,
        protected TranslatorInterface $translator,
        protected ExtensionManager $extensions,
        protected Dispatcher $events,
        protected Container $container
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertAdmin();

        $body = (array) $request->getParsedBody();

        $dryRun = (bool) Arr::get($body, 'dryRun');
        $suspended = (bool) Arr::get($body, 'suspended');
        $lastActivity = (string) Arr::get($body, 'lastActivity');
        $targetType = (string) (Arr::get($body, 'targetType') ?: 'all');
        $groupIds = $this->normalizeIds(Arr::get($body, 'groupIds', []));
        $userIds = $this->normalizeIds(Arr::get($body, 'userIds', []));
        $filter = $this->normalizeFilter(Arr::get($body, 'filter', []));
        $filterQuery = trim((string) Arr::get($body, 'filterQuery', ''));

        $rules = [
            'lastActivity' => 'nullable|date',
            'targetType' => 'required|string|in:all,recipients,groups,users,filter',
            'groupIds' => ! $dryRun && $targetType === 'groups' ? 'required|array|min:1' : 'array',
            'groupIds.*' => 'integer|min:1|not_in:'.Group::GUEST_ID,
            'userIds' => ! $dryRun && $targetType === 'users' ? 'required|array|min:1' : 'array',
            'userIds.*' => 'integer|min:1',
            'filter' => ! $dryRun && $targetType === 'filter' ? 'required|array|min:1' : 'array',
        ];

        $this->validation->make([
            'lastActivity' => $lastActivity ?: null,
            'targetType' => $targetType,
            'groupIds' => $groupIds,
            'userIds' => $userIds,
            'filter' => $filter,
        ], $rules)->validate();

        if (
            $dryRun
            && (
                ($targetType === 'recipients' && $groupIds === [] && $userIds === [])
                || ($targetType === 'groups' && $groupIds === [])
                || ($targetType === 'users' && $userIds === [])
                || ($targetType === 'filter' && $filter === [])
            )
        ) {
            return new JsonResponse([
                'userMatchCount' => 0,
            ]);
        }

        if ($targetType === 'recipients' && ! $dryRun && $groupIds === [] && $userIds === []) {
            throw new ValidationException([
                'recipients' => $this->translator->trans('huoxin-money-reward.api.error.noRecipients'),
            ]);
        }

        $query = User::query();

        if ($targetType === 'recipients') {
            if (! in_array(Group::MEMBER_ID, $groupIds, true)) {
                $query->where(function (Builder $sub) use ($groupIds, $userIds): void {
                    if ($groupIds !== []) {
                        $sub->orWhereHas('groups', function (Builder $groupQuery) use ($groupIds): void {
                            $groupQuery->whereIn('groups.id', $groupIds);
                        });
                    }

                    if ($userIds !== []) {
                        $sub->orWhereIn('users.id', $userIds);
                    }
                });
            }
        } elseif ($targetType === 'groups') {
            // Group::MEMBER_ID is implicit for every registered user in Flarum and not stored in group_user.
            if (! in_array(Group::MEMBER_ID, $groupIds, true)) {
                $query->whereHas('groups', function (Builder $builder) use ($groupIds): void {
                    $builder->whereIn('groups.id', $groupIds);
                });
            }
        } elseif ($targetType === 'users') {
            $query->whereIn('users.id', $userIds);
        } elseif ($targetType === 'filter') {
            $query = $this->applyUserSearchFilter($query, $actor, $filter);
        }

        if (! $suspended && $this->extensions->isEnabled('flarum-suspend')) {
            $query->where(function (Builder $builder): void {
                $builder->whereNull('suspended_until')
                    ->orWhere('suspended_until', '<', Carbon::now());
            });
        }

        if ($lastActivity) {
            $query->where('last_seen_at', '>=', Carbon::parse($lastActivity));
        }

        $count = $query->count();

        if ($dryRun) {
            return new JsonResponse([
                'userMatchCount' => $count,
            ]);
        }

        $amount = (float) Arr::get($body, 'amount');
        $notify = (bool) Arr::get($body, 'notify');
        $message = (string) Arr::get($body, 'message') ?: null;

        $this->validation->make(compact('amount', 'message'), [
            'amount' => 'required|numeric|gt:0',
            'message' => 'nullable|string|max:20000',
        ])->validate();

        $record = new MoneyToAllRecord();
        $record->amount = $amount;
        $record->user()->associate($actor);
        $record->save();

        $recipients = [];
        $sentCount = 0;

        $query->orderBy('id')->chunkById(200, function ($users) use ($actor, $amount, $notify, &$recipients, &$sentCount): void {
            $sentCount += $this->transfers->grantBulkMoney($users->all(), $amount, $actor);

            if ($notify) {
                foreach ($users as $user) {
                    $recipients[] = $user;
                }
            }
        });

        if ($notify) {
            $this->notifications->sync(new MoneyReceivedBlueprint($record, $amount, $message), $recipients);
        }

        $this->events->dispatch(new BulkMoneySent(
            $record,
            $actor,
            $amount,
            $sentCount,
            $notify,
            $suspended,
            $lastActivity ?: null,
            $targetType,
            in_array($targetType, ['recipients', 'groups'], true) ? $groupIds : [],
            in_array($targetType, ['recipients', 'users'], true) ? $userIds : [],
            $targetType === 'filter' ? $filterQuery : ''
        ));

        return new JsonResponse([
            'userMatchCount' => $count,
        ]);
    }

    /**
     * Apply Flarum's UserSearcher fulltext and registered filters without materializing all rows at once.
     *
     * @param Builder<User> $query
     * @param array<string, mixed> $filter
     * @return Builder<User>
     */
    protected function applyUserSearchFilter(Builder $query, User $actor, array $filter): Builder
    {
        /** @var array<string, class-string<\Flarum\Search\AbstractFulltextFilter>> $fulltextMap */
        $fulltextMap = $this->container->make('flarum.search.fulltext');
        /** @var array<string, array<int, class-string<\Flarum\Search\Filter\FilterInterface>>> $filtersMap */
        $filtersMap = $this->container->make('flarum.search.filters');

        $fulltextClass = $fulltextMap[UserSearcher::class] ?? null;
        $filterManager = new FilterManager(
            $fulltextClass ? $this->container->make($fulltextClass) : null
        );

        foreach ($filtersMap[UserSearcher::class] ?? [] as $filterClass) {
            $filterManager->add($this->container->make($filterClass));
        }

        $hasFulltext = isset($filter['q']) && $filter['q'] !== '';
        $searchState = new DatabaseSearchState($actor, $hasFulltext);
        $searchState->setQuery($query);

        $filterManager->apply($searchState, $filter);

        if ($filter !== [] && $searchState->getActiveFilters() === []) {
            throw new ValidationException([
                'filter' => $this->translator->trans('huoxin-money-reward.api.error.invalidFilter'),
            ]);
        }

        /** @var Builder<User> $filteredQuery */
        $filteredQuery = $searchState->getQuery();

        return $filteredQuery;
    }

    /**
     * @return int[]
     */
    protected function normalizeIds(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', $raw)));
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalizeFilter(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $normalized = [];

        foreach ($raw as $key => $value) {
            if (! is_string($key) || $key === '') {
                continue;
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }
}
