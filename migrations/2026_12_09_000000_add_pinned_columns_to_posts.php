<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $schema->table('posts', function (Blueprint $table) {
            $table->dateTime('pinned_at')->nullable();
            // No foreign key: adding one makes InnoDB copy the whole posts table. ClearPinnerOnUserDeletion nulls it instead.
            $table->unsignedInteger('pinned_by_user_id')->nullable()->index();
            $table->index(['discussion_id', 'pinned_at']);
        });
    },
    'down' => function (Builder $schema) {
        $schema->table('posts', function (Blueprint $table) {
            $table->dropIndex(['pinned_by_user_id']);
            $table->dropIndex(['discussion_id', 'pinned_at']);
            $table->dropColumn(['pinned_at', 'pinned_by_user_id']);
        });
    },
];
