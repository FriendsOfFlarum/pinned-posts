<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Mcp;

use Flarum\Mcp\Capability\McpContext;

class PinInstructions
{
    public function __invoke(McpContext $context): ?string
    {
        // Anywhere: the permission may be granted for some tags only.
        if (!$context->actor->hasPermissionLike('discussion.pinPosts')) {
            return null;
        }

        return 'Pin a reply below the first post, where the discussion\'s canPinPosts allows: update_resource on posts with {"isPinned": true} or false.'
            .' List pinned: list_resources on posts with filter {"discussion": "<ID>", "pinned": "true"}.';
    }
}
