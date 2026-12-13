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

namespace Huoxin\MoneyReward\Model;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;
use Flarum\Post\Post;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $post_id
 * @property int|null $giver_user_id
 * @property int|null $receiver_user_id
 * @property float $amount
 * @property bool $new_money
 * @property string|null $comment
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Reward extends AbstractModel
{
    use HasFactory;

    protected $table = 'huoxin_money_rewards';

    public $timestamps = true;

    /** @var array<string, string> */
    protected $casts = [
        'amount' => 'float',
        'new_money' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function giver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'giver_user_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_user_id');
    }
}
