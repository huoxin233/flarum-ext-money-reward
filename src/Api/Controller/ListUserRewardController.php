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

use Flarum\Api\Controller\AbstractListController;
use Flarum\Http\RequestUtil;
use Flarum\User\UserRepository;
use Huoxin\MoneyReward\Api\Serializer\RewardSerializer;
use Huoxin\MoneyReward\Model\Reward;
use Illuminate\Support\Arr;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

class ListUserRewardController extends AbstractListController
{
    public $serializer = RewardSerializer::class;

    public $include = [
        'post.discussion',
        'giver',
        'receiver',
    ];

    public function __construct(
        protected UserRepository $repository
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);

        $user = $this->repository->findOrFail(Arr::get($request->getQueryParams(), 'id'), $actor);

        $actor->assertCan('seeMoneyRewardHistory', $user);

        return Reward::query()
            ->where('giver_user_id', $user->id)
            ->orWhere('receiver_user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
