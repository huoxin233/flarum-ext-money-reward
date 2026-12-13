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
use Flarum\Http\UrlGenerator;
use Flarum\Post\PostRepository;
use Flarum\User\UserRepository;
use Huoxin\MoneyReward\Api\Serializer\RewardSerializer;
use Huoxin\MoneyReward\Model\Reward;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

/**
 * @TODO: Remove this in favor of one of the API resource classes that were added.
 *      Or extend an existing API Resource to add this to.
 *      Or use a vanilla RequestHandlerInterface controller.
 *      @link https://docs.flarum.org/2.x/extend/api#endpoints
 */
class ListUserRewardController extends AbstractListController
{
    public $serializer = RewardSerializer::class;

    /** @var string[] */
    public $include = [
        'post.discussion',
        'giver',
        'receiver',
    ];

    public function __construct(
        protected UserRepository $repository,
        protected PostRepository $posts,
        protected UrlGenerator $url
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $actor = RequestUtil::getActor($request);
        $user = $this->repository->findOrFail(Arr::get($request->getQueryParams(), 'id'), $actor);

        $actor->assertCan('seeMoneyRewardHistory', $user);

        $limit = $this->extractLimit($request);
        $offset = $this->extractOffset($request);

        /** @var Collection<Reward> $rewards */
        $rewards = Reward::query()
            ->where(function ($query) use ($user) {
                $query->where('giver_user_id', $user->id)
                    ->orWhere('receiver_user_id', $user->id);
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->skip($offset)
            ->take($limit + 1)
            ->get();

        $hasMoreResults = $limit > 0 && $rewards->count() > $limit;

        if ($hasMoreResults) {
            $rewards->pop();
        }

        $document->addPaginationLinks(
            $this->url->to('api')->route('money-reward.history', ['id' => $user->id]),
            $request->getQueryParams(),
            $offset,
            $limit,
            $hasMoreResults ? null : 0
        );

        if (! $actor->hasPermission('huoxin-money-reward.auditPrivateRewards')) {
            $postIds = $rewards->pluck('post_id')->filter()->unique()->values()->all();
            $visibleMap = $postIds !== []
                ? array_flip($this->posts->filterVisibleIds($postIds, $actor))
                : [];

            foreach ($rewards as $reward) {
                if ($reward->post_id !== null && ! isset($visibleMap[(int) $reward->post_id])) {
                    $reward->setRelation('post', null);
                    $reward->setAttribute('post_redacted', true);
                }
            }
        }

        $this->loadRelations($rewards, ['giver', 'receiver'], $request);

        $visibleRewards = new Collection(
            $rewards->filter(fn (Reward $reward) => $reward->post_id !== null && ! $reward->getAttribute('post_redacted'))->all()
        );

        if ($visibleRewards->isNotEmpty()) {
            $this->loadRelations($visibleRewards, ['post.discussion'], $request);
        }

        return $rewards;
    }
}
