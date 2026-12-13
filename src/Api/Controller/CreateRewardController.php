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

use Flarum\Api\Controller\AbstractCreateController;
use Flarum\Api\Serializer\PostSerializer;
use Flarum\Foundation\ValidationException;
use Flarum\Http\RequestUtil;
use Flarum\Locale\Translator;
use Flarum\Post\PostRepository;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use Huoxin\MoneyReward\Event\PostRewarded;
use Huoxin\MoneyReward\Model\Reward;
use Huoxin\MoneyReward\Service\MoneyTransferService;
use Huoxin\MoneyReward\Support\RewardConfig;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Arr;
use Psr\Http\Message\ServerRequestInterface;
use Tobscure\JsonApi\Document;

/**
 * @TODO: Remove this in favor of one of the API resource classes that were added.
 *      Or extend an existing API Resource to add this to.
 *      Or use a vanilla RequestHandlerInterface controller.
 *      @link https://docs.flarum.org/2.x/extend/api#endpoints
 */
class CreateRewardController extends AbstractCreateController
{
    // We return the post with moneyRewards relation so that the UI updates with the new reward
    public $serializer = PostSerializer::class;

    /** @var string[] */
    public $include = [
        // We include giver because it's listed under the post and also to update the actor's balance in the UI
        'moneyRewards.giver',
        'moneyRewards.fullGiver',
        // Receiver is not shown under the post, but this will update their balance in the user card
        'moneyRewards.fullReceiver',
    ];

    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected PostRepository $repository,
        protected Factory $validation,
        protected Translator $translator,
        protected MoneyTransferService $transfers,
        protected Dispatcher $events
    ) {
    }

    protected function data(ServerRequestInterface $request, Document $document)
    {
        $attributes = (array) Arr::get($request->getParsedBody(), 'data.attributes');

        $actor = RequestUtil::getActor($request);

        $post = $this->repository->findOrFail(Arr::get($request->getQueryParams(), 'id'), $actor);

        $actor->assertCan('rewardWithMoney', $post);

        $amount = floatval(Arr::get($attributes, 'amount'));
        $rawComment = Arr::get($attributes, 'comment');
        $comment = is_string($rawComment) && $rawComment !== '' ? $rawComment : null;

        $this->validation->make([
            'amount' => $amount,
            'comment' => $comment,
        ], [
            'amount' => 'required|numeric|gt:0',
            'comment' => 'nullable|string|max:20000',
        ])->validate();

        $this->validateAmount($amount, $actor);

        $createMoney = (bool) Arr::get($attributes, 'createMoney');
        $recipient = $post->user;

        if ($createMoney) {
            $actor->assertCan('huoxin-money-reward.createMoney');
        } elseif ((float) $actor->getAttribute('money') < $amount) {
            throw new ValidationException([
                'amount' => $this->translator->trans('huoxin-money-reward.api.error.notEnoughFunds'),
            ]);
        }

        /** @var Reward|null $createdReward */
        $createdReward = null;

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
                'receiverUsername' => (string) ($recipient?->username ?? ''),
            ],
            function (?User $lockedActor, User $lockedRecipient) use ($post, $actor, $amount, $createMoney, $comment, &$createdReward): void {
                $reward = new Reward();
                $reward->post()->associate($post);
                $reward->giver()->associate($lockedActor ?? $actor);
                $reward->receiver()->associate($lockedRecipient);
                $reward->amount = $amount;
                $reward->new_money = $createMoney;
                $reward->comment = $comment;
                $reward->save();

                $createdReward = $reward;
            }
        );

        if (! $transferred) {
            throw new ValidationException([
                'amount' => $this->translator->trans('huoxin-money-reward.api.error.notEnoughFunds'),
            ]);
        }

        if ($createdReward instanceof Reward) {
            $this->events->dispatch(new PostRewarded(
                $createdReward,
                $post,
                $actor,
                $recipient,
                $amount,
                $createMoney
            ));
        }

        return $post;
    }

    protected function validateAmount(float $amount, User $actor): void
    {
        $preselection = RewardConfig::preselection($this->settings);

        if ($preselection !== [] && in_array($amount, array_map('floatval', $preselection), true)) {
            // No need to validate custom amounts if it matched one of the preselections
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
            'min:'.max(0, (float) $this->settings->get('huoxin-money-reward.min')),
            function ($attribute, $value, $fail) {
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
