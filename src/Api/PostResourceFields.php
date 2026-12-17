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

use Carbon\Carbon;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Post\CommentPost;
use Flarum\Post\Post;
use Flarum\Settings\SettingsRepositoryInterface;
use FoF\PinnedPosts\Event\PostWasPinned;
use FoF\PinnedPosts\Event\PostWasUnpinned;
use Illuminate\Contracts\Events\Dispatcher;

class PostResourceFields
{
    public function __construct(
        protected SettingsRepositoryInterface $settings,
        protected TranslatorInterface $translator,
        protected Dispatcher $events
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('isPinned')
                ->description('Whether the post is pinned below the first post of its discussion. Set to true to pin it, false to unpin it.')
                ->get(fn (Post $post) => $post->pinned_at !== null)
                ->writable(function (Post $post, Context $context) {
                    return $context->updating()
                        && $context->getActor()->can('pinPosts', $post->discussion);
                })
                ->set(function (Post $post, bool $value, Context $context) {
                    if ($value === ($post->pinned_at !== null)) {
                        return;
                    }

                    $value ? $this->pin($post, $context) : $this->unpin($post, $context);
                }),
            Schema\DateTime::make('pinnedAt')
                ->description('When the post was pinned.')
                ->property('pinned_at')
                ->visible(fn (Post $post) => $post->pinned_at !== null),
            Schema\Relationship\ToOne::make('pinnedBy')
                ->description('The user who pinned the post.')
                ->type('users')
                ->includable(),
        ];
    }

    protected function pin(Post $post, Context $context): void
    {
        $actor = $context->getActor();

        // is_approved exists only with flarum/approval.
        if (! $post instanceof CommentPost
            || $post->id === $post->discussion->first_post_id
            || $post->hidden_at !== null
            || $post->getAttribute('is_approved') === false) {
            throw new ValidationException([
                'isPinned' => $this->translator->trans('fof-pinned-posts.api.cannot_pin_post'),
            ]);
        }

        $max = max(1, (int) $this->settings->get('fof-pinned-posts.max_per_discussion'));
        // Only pins the actor can see, and not hidden ones: the section leaves those out, and
        // counting pins the actor can't see would reveal them.
        $pinned = Post::whereVisibleTo($actor)
            ->where('discussion_id', $post->discussion_id)
            ->whereNotNull('pinned_at')
            ->whereNull('hidden_at')
            ->count();

        if ($pinned >= $max) {
            throw new ValidationException([
                'isPinned' => $this->translator->trans('fof-pinned-posts.api.limit_reached', ['count' => $max]),
            ]);
        }

        $post->pinned_at = Carbon::now();
        $post->pinned_by_user_id = $actor->id;
        $post->unsetRelation('pinnedBy');

        $post->afterSave(fn (Post $post) => $this->events->dispatch(new PostWasPinned($post, $actor)));
    }

    protected function unpin(Post $post, Context $context): void
    {
        $actor = $context->getActor();
        $pinnedBy = $post->pinnedBy;

        $post->pinned_at = null;
        $post->pinned_by_user_id = null;
        $post->unsetRelation('pinnedBy');

        $post->afterSave(fn (Post $post) => $this->events->dispatch(new PostWasUnpinned($post, $actor, $pinnedBy)));
    }
}
