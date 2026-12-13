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

namespace Huoxin\MoneyReward\Api\Serializer;

use Flarum\Api\Serializer\AbstractSerializer;
use Flarum\Api\Serializer\BasicPostSerializer;
use Flarum\Api\Serializer\BasicUserSerializer;
use Flarum\Api\Serializer\UserSerializer;
use Huoxin\MoneyReward\Model\Reward;
use Tobscure\JsonApi\Relationship;

/**
 * @TODO: Remove this in favor of one of the API resource classes that were added.
 *      Or extend an existing API Resource to add this to.
 *      Or use a vanilla RequestHandlerInterface controller.
 *      @link https://docs.flarum.org/2.x/extend/api#endpoints
 */
class RewardSerializer extends AbstractSerializer
{
    protected $type = 'money-reward';

    /**
     * @param Reward $reward
     * @return array<string, mixed>
     */
    protected function getDefaultAttributes($reward): array
    {
        $redacted = (bool) $reward->getAttribute('post_redacted');

        return [
            'amount' => $reward->amount,
            'newMoney' => (bool) $reward->new_money,
            'comment' => $redacted ? null : $reward->comment,
            'postRedacted' => $redacted,
            'createdAt' => $this->formatDate($reward->created_at),
        ];
    }

    /** @param Reward $reward */
    public function post($reward): ?Relationship
    {
        if ($reward->getAttribute('post_redacted')) {
            return null;
        }

        return $this->hasOne($reward, BasicPostSerializer::class);
    }

    /** @param Reward $reward */
    public function giver($reward): ?Relationship
    {
        return $this->hasOne($reward, BasicUserSerializer::class);
    }

    /** @param Reward $reward */
    public function receiver($reward): ?Relationship
    {
        return $this->hasOne($reward, BasicUserSerializer::class);
    }

    /** @param Reward $reward */
    public function fullGiver($reward): ?Relationship
    {
        // Same relation but with complete serializer to refresh user profile
        return $this->hasOne($reward, UserSerializer::class, 'giver');
    }

    /** @param Reward $reward */
    public function fullReceiver($reward): ?Relationship
    {
        return $this->hasOne($reward, UserSerializer::class, 'receiver');
    }
}
