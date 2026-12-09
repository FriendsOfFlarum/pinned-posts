<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Api;

use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;

class DiscussionResourceFields
{
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('canPinPosts')
                ->get(fn (Discussion $discussion, Context $context) => $context->getActor()->can('pinPosts', $discussion)),
            Schema\Relationship\ToMany::make('pinnedPosts')
                ->description('The posts pinned below the first post, in the order they appear in the discussion.')
                ->type('posts')
                ->includable(),
        ];
    }
}
