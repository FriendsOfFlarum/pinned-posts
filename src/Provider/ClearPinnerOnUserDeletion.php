<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Provider;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Post\Post;
use Flarum\User\User;

class ClearPinnerOnUserDeletion extends AbstractServiceProvider
{
    public function boot(): void
    {
        // An Eloquent hook rather than an event, so it also covers deletions outside the API.
        User::deleting(function (User $user) {
            Post::query()->where('pinned_by_user_id', $user->id)->update(['pinned_by_user_id' => null]);
        });
    }
}
