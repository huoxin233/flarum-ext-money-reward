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

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        if ($schema->hasTable('huoxin_money_rewards')) {
            return;
        }

        $schema->create('huoxin_money_rewards', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('post_id')->nullable();
            $table->unsignedInteger('giver_user_id')->nullable();
            $table->unsignedInteger('receiver_user_id')->nullable();
            $table->double('amount');
            $table->boolean('new_money')->default(false);
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index(['giver_user_id', 'created_at']);
            $table->index(['receiver_user_id', 'created_at']);
            $table->index(['post_id', 'created_at']);

            $table->foreign('post_id')->references('id')->on('posts')->onDelete('set null');
            $table->foreign('giver_user_id')->references('id')->on('users')->onDelete('set null');
            $table->foreign('receiver_user_id')->references('id')->on('users')->onDelete('set null');
        });
    },
    'down' => function (Builder $schema) {
        $schema->dropIfExists('huoxin_money_rewards');
    },
];
