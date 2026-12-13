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
use Huoxin\MoneyReward\Model\MoneyToAllRecord;
use Huoxin\MoneyReward\Notification\MoneyReceivedBlueprint;
use Huoxin\MoneyReward\Service\MoneyTransferService;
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
        protected ExtensionManager $extensions
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $actor = RequestUtil::getActor($request);
        $actor->assertAdmin();

        $query = User::query();

        if (! Arr::get($request->getParsedBody(), 'suspended') && $this->extensions->isEnabled('flarum-suspend')) {
            $query->where(function (Builder $builder) {
                $builder->whereNull('suspended_until')
                    ->orWhere('suspended_until', '<', Carbon::now());
            });
        }

        $lastActivity = (string) Arr::get($request->getParsedBody(), 'lastActivity');

        if ($lastActivity) {
            $lastActivityDate = Carbon::parse($lastActivity);

            $query->where('last_seen_at', '>=', $lastActivityDate);
        }

        $count = $query->count();

        $amount = (float) Arr::get($request->getParsedBody(), 'amount');
        $notify = (bool) Arr::get($request->getParsedBody(), 'notify');
        $message = (string) Arr::get($request->getParsedBody(), 'message') ?: null;
        $dryRun = (bool) Arr::get($request->getParsedBody(), 'dryRun');

        $this->validation->make(compact('amount', 'message'), [
            'amount' => $dryRun ? 'nullable|numeric|min:0' : 'required|numeric|gt:0',
            'message' => 'nullable|string|max:20000',
        ])->validate();

        if (! $dryRun) {
            $record = new MoneyToAllRecord();
            $record->amount = $amount;
            $record->user()->associate($actor);
            $record->save();

            $recipients = [];

            $query->orderBy('id')->chunkById(200, function ($users) use ($actor, $amount, $notify, &$recipients): void {
                $this->transfers->grantBulkMoney($users->all(), $amount, $actor);

                if ($notify) {
                    foreach ($users as $user) {
                        $recipients[] = $user;
                    }
                }
            });

            if ($notify) {
                $this->notifications->sync(new MoneyReceivedBlueprint($record, $amount, $message), $recipients);
            }
        }

        return new JsonResponse([
            'userMatchCount' => $count,
        ]);
    }
}
