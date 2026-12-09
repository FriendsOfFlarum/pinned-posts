<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts;

use Flarum\Api\Endpoint;
use Flarum\Api\Resource;
use Flarum\Audit\Extend\Audit;
use Flarum\Discussion\Discussion;
use Flarum\Extend;
use Flarum\Post\Post;
use Flarum\Realtime\Extend\Realtime;
use Flarum\User\User;
use FoF\PinnedPosts\Event\PostWasPinned;
use FoF\PinnedPosts\Event\PostWasUnpinned;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/resources/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/resources/locale'),

    (new Extend\Model(Post::class))
        ->cast('pinned_at', 'datetime')
        ->cast('pinned_by_user_id', 'int')
        ->belongsTo('pinnedBy', User::class, 'pinned_by_user_id'),

    (new Extend\Model(Discussion::class))
        ->relationship('pinnedPosts', function (Discussion $discussion) {
            return $discussion->hasMany(Post::class)
                ->whereNotNull('pinned_at')
                ->orderBy('number');
        }),

    (new Extend\ApiResource(Resource\PostResource::class))
        ->fields(Api\PostResourceFields::class)
        ->endpoint(Endpoint\Update::class, function (Endpoint\Update $endpoint) {
            return $endpoint->addDefaultInclude(['pinnedBy']);
        }),

    (new Extend\ApiResource(Resource\DiscussionResource::class))
        ->fields(Api\DiscussionResourceFields::class)
        ->endpoint(Endpoint\Show::class, function (Endpoint\Show $endpoint) {
            return $endpoint->addDefaultInclude(['pinnedPosts', 'pinnedPosts.user', 'pinnedPosts.pinnedBy']);
        }),

    (new Extend\Notification())
        ->type(Notification\PostPinnedBlueprint::class, ['alert']),

    (new Extend\Event())
        ->subscribe(Listener\NotifyPostAuthor::class),

    (new Extend\Settings())
        ->default('fof-pinned-posts.max_per_discussion', 5),

    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-audit', fn () => [
            (new Audit())
                ->listen(PostWasPinned::class, 'post.pinned', fn (PostWasPinned $event) => [
                    'discussion_id' => $event->post->discussion_id,
                    'post_id'       => $event->post->id,
                ])
                ->listen(PostWasUnpinned::class, 'post.unpinned', fn (PostWasUnpinned $event) => [
                    'discussion_id' => $event->post->discussion_id,
                    'post_id'       => $event->post->id,
                ]),
        ])
        ->whenExtensionEnabled('flarum-realtime', fn () => [
            (new Realtime())
                ->broadcastModelEvent(
                    [PostWasPinned::class, PostWasUnpinned::class],
                    fn (PostWasPinned|PostWasUnpinned $event) => $event->post,
                    fn (PostWasPinned|PostWasUnpinned $event) => $event->actor,
                    'pinnedPostsMutation'
                ),
        ]),
];
