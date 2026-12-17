<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Listener;

use Flarum\Notification\NotificationSyncer;
use FoF\PinnedPosts\Event\PostWasPinned;
use FoF\PinnedPosts\Event\PostWasUnpinned;
use FoF\PinnedPosts\Notification\PostPinnedBlueprint;
use Illuminate\Contracts\Events\Dispatcher;

class NotifyPostAuthor
{
    public function __construct(
        protected NotificationSyncer $notifications
    ) {
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(PostWasPinned::class, [$this, 'whenPinned']);
        $events->listen(PostWasUnpinned::class, [$this, 'whenUnpinned']);
    }

    public function whenPinned(PostWasPinned $event): void
    {
        $author = $event->post->user;

        // An author who lost access, e.g. after the discussion moved to a restricted tag, isn't told.
        if ($author && $author->id !== $event->actor->id && $event->post->isVisibleTo($author)) {
            $this->notifications->sync(new PostPinnedBlueprint($event->post, $event->actor), [$author]);
        }
    }

    public function whenUnpinned(PostWasUnpinned $event): void
    {
        // Matched on whoever pinned the post, who may not be who unpins it. When their
        // account is gone, the notification's sender is null too, and still matches.
        $this->notifications->delete(new PostPinnedBlueprint($event->post, $event->pinnedBy));
    }
}
