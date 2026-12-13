<?php

/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Huoxin\MoneyReward\Service;

use AntoineFr\Money\Event\MoneyUpdated;
use Flarum\Extension\ExtensionManager;
use Flarum\User\User;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

class MoneyTransferService
{
    private const BALANCE_MANAGER_CLASS = 'Huoxin\\MoneyWithHistory\\Service\\BalanceManager';

    public function __construct(
        protected Container $container,
        protected Dispatcher $events,
        protected ConnectionInterface $connection,
        protected ExtensionManager $extensions
    ) {
    }

    /**
     * Transfer a post reward from actor (or newly created money) to recipient.
     *
     * Uses Huoxin\MoneyWithHistory\Service\BalanceManager when money-with-history is enabled;
     * otherwise falls back to direct User::$money updates and AntoineFr\Money\Event\MoneyUpdated.
     *
     * @param array<string, mixed> $sourceParams
     * @param callable(?User, User): void $withinTransaction
     */
    public function transferPostReward(
        User $actor,
        ?User $recipient,
        float $amount,
        bool $createMoney,
        array $sourceParams,
        callable $withinTransaction
    ): bool {
        if ($recipient === null || $amount <= 0.0) {
            return false;
        }

        if ($balanceManager = $this->resolveBalanceManager()) {
            return (bool) $balanceManager->transferBalance(
                $createMoney ? null : $actor,
                $recipient,
                $amount,
                'POST_TIP_REWARD',
                'huoxin-money-reward.forum.money-history.sent',
                'huoxin-money-reward.forum.money-history.received',
                $sourceParams,
                $actor,
                $withinTransaction
            );
        }

        $updatedUsers = [];

        $transferred = (bool) $this->connection->transaction(function () use (
            $actor,
            $recipient,
            $amount,
            $createMoney,
            $withinTransaction,
            &$updatedUsers
        ): bool {
            $userIds = [(int) $recipient->id];

            if (! $createMoney) {
                $userIds[] = (int) $actor->id;
            }

            $lockedUsers = User::query()
                ->whereIn('id', array_values(array_unique($userIds)))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var User|null $lockedRecipient */
            $lockedRecipient = $lockedUsers->get((int) $recipient->id);
            /** @var User|null $lockedActor */
            $lockedActor = ! $createMoney ? $lockedUsers->get((int) $actor->id) : null;

            if ($lockedRecipient === null) {
                return false;
            }

            if (! $createMoney) {
                $actorBalance = (float) $lockedActor?->getAttribute('money');

                if ($lockedActor === null || $actorBalance < $amount) {
                    return false;
                }

                $newActorBalance = $actorBalance - $amount;
                $lockedActor->setAttribute('money', $newActorBalance);
                $lockedActor->save();
                $actor->setAttribute('money', $newActorBalance);
                $updatedUsers[] = $lockedActor;
            }

            $newRecipientBalance = (float) $lockedRecipient->getAttribute('money') + $amount;
            $lockedRecipient->setAttribute('money', $newRecipientBalance);
            $lockedRecipient->save();
            $recipient->setAttribute('money', $newRecipientBalance);
            $updatedUsers[] = $lockedRecipient;

            $withinTransaction($lockedActor, $lockedRecipient);

            return true;
        });

        if ($transferred) {
            foreach ($updatedUsers as $updatedUser) {
                $this->dispatchAntoineFrMoneyUpdated($updatedUser);
            }
        }

        return $transferred;
    }

    /**
     * Grant money to a batch of users.
     *
     * @param User[] $users
     */
    public function grantBulkMoney(array $users, float $amount, User $actor): int
    {
        if ($users === [] || $amount <= 0.0) {
            return 0;
        }

        if ($balanceManager = $this->resolveBalanceManager()) {
            return (int) $balanceManager->adjustBalances(
                $users,
                $amount,
                'MONEY_TO_ALL',
                'huoxin-money-reward.forum.money-history.money_received',
                [],
                $actor
            );
        }

        $userIds = array_values(array_unique(array_filter(array_map(
            fn (mixed $user): int => $user instanceof User ? (int) $user->id : 0,
            $users
        ))));

        if ($userIds === []) {
            return 0;
        }

        $count = 0;

        $this->connection->transaction(function () use ($userIds, $amount, &$count): void {
            $count = User::query()
                ->whereIn('id', $userIds)
                ->increment('money', $amount);
        });

        foreach ($users as $user) {
            if (! $user instanceof User) {
                continue;
            }

            $user->setAttribute('money', (float) $user->getAttribute('money') + $amount);
            $this->dispatchAntoineFrMoneyUpdated($user);
        }

        return $count;
    }

    protected function resolveBalanceManager(): ?object
    {
        if (
            $this->extensions->isEnabled('huoxin-money-with-history')
            && class_exists(self::BALANCE_MANAGER_CLASS)
        ) {
            $manager = $this->container->make(self::BALANCE_MANAGER_CLASS);

            return is_object($manager) ? $manager : null;
        }

        return null;
    }

    protected function dispatchAntoineFrMoneyUpdated(User $user): void
    {
        if (class_exists(MoneyUpdated::class)) {
            $this->events->dispatch(new MoneyUpdated($user));
        }
    }
}
