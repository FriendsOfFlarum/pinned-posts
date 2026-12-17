<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Event;

use Flarum\Post\Post;
use Flarum\User\User;

class PostWasUnpinned
{
    public function __construct(
        public Post $post,
        public User $actor,
        public ?User $pinnedBy
    ) {
    }
}
