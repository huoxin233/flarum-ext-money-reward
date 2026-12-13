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
use Flarum\Http\RequestUtil;
use Flarum\Notification\NotificationSyncer;
use Flarum\User\User;
use Huoxin\MoneyReward\Event\BulkMoneySent;
use Huoxin\MoneyReward\Model\MoneyToAllRecord;
use Huoxin\MoneyReward\Notification\MoneyReceivedBlueprint;
use Huoxin\MoneyReward\Service\MoneyTransferService;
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
        protected ExtensionManager $extensions,
        protected Dispatcher $events
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertAdmin();

        $dryRun = (bool) Arr::get($request->getParsedBody(), 'dryRun');
        $suspended = (bool) Arr::get($request->getParsedBody(), 'suspended');
        $lastActivity = (string) Arr::get($request->getParsedBody(), 'lastActivity');

        $this->validation->make([
            'lastActivity' => $lastActivity ?: null,
        ], [
            'lastActivity' => 'nullable|date',
        ])->validate();

        $query = User::query();

        if (! $suspended && $this->extensions->isEnabled('flarum-suspend')) {
            $query->where(function (Builder $builder) {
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

        $amount = (float) Arr::get($request->getParsedBody(), 'amount');
        $notify = (bool) Arr::get($request->getParsedBody(), 'notify');
        $message = (string) Arr::get($request->getParsedBody(), 'message') ?: null;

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
            $lastActivity ?: null
        ));

        return new JsonResponse([
            'userMatchCount' => $count,
        ]);
    }
}
