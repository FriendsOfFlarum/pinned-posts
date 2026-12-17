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
use Flarum\Mcp\Extend\Mcp;
use Flarum\Post\Filter\PostSearcher;
use Flarum\Post\Post;
use Flarum\Realtime\Extend\Realtime;
use Flarum\Search\Database\DatabaseSearchDriver;
use Flarum\User\User;
use FoF\PinnedPosts\Event\PostWasPinned;
use FoF\PinnedPosts\Event\PostWasUnpinned;
use FoF\PinnedPosts\Filter\PinnedFilter;
use FoF\PinnedPosts\Mcp\PinInstructions;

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
                ->whereNull('posts.hidden_at')
                ->orderBy('number');
        }),

    (new Extend\ApiResource(Resource\PostResource::class))
        ->fields(Api\PostResourceFields::class)
        ->endpoint([Endpoint\Index::class, Endpoint\Show::class, Endpoint\Update::class], function (Endpoint\Index|Endpoint\Show|Endpoint\Update $endpoint) {
            // For admin viewers, UserResource's credential checks read each included user's groups.
            return $endpoint
                ->addDefaultInclude(['pinnedBy'])
                ->eagerLoadWhenIncluded(['pinnedBy' => ['pinnedBy.groups']]);
        }),

    (new Extend\ApiResource(Resource\DiscussionResource::class))
        ->fields(Api\DiscussionResourceFields::class)
        ->endpoint(Endpoint\Show::class, function (Endpoint\Show $endpoint) {
            return $endpoint
                ->addDefaultInclude(['pinnedPosts', 'pinnedPosts.user', 'pinnedPosts.pinnedBy'])
                ->eagerLoadWhenIncluded([
                    'pinnedPosts.user'     => ['pinnedPosts.user.groups'],
                    'pinnedPosts.pinnedBy' => ['pinnedPosts.pinnedBy.groups'],
                ]);
        }),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addFilter(PostSearcher::class, PinnedFilter::class),

    (new Extend\Notification())
        ->type(Notification\PostPinnedBlueprint::class, ['alert']),

    (new Extend\Event())
        ->subscribe(Listener\NotifyPostAuthor::class),

    (new Extend\ServiceProvider())
        ->register(Provider\ClearPinnerOnUserDeletion::class),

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
        // Mentions only batches its lookups for the posts list, not for posts included with a discussion.
        ->whenExtensionEnabled('flarum-mentions', fn () => [
            (new Extend\ApiResource(Resource\DiscussionResource::class))
                ->endpoint(Endpoint\Show::class, fn (Endpoint\Show $endpoint) => $endpoint->eagerLoadWhenIncluded([
                    'pinnedPosts' => [
                        'pinnedPosts.mentionsUsers', 'pinnedPosts.mentionsPosts',
                        'pinnedPosts.mentionsPosts.user', 'pinnedPosts.mentionsPosts.discussion', 'pinnedPosts.mentionsGroups',
                    ],
                ])),
            (new Extend\Conditional())
                ->whenExtensionEnabled('flarum-tags', fn () => [
                    (new Extend\ApiResource(Resource\DiscussionResource::class))
                        ->endpoint(Endpoint\Show::class, fn (Endpoint\Show $endpoint) => $endpoint->eagerLoadWhenIncluded([
                            'pinnedPosts' => ['pinnedPosts.mentionsTags'],
                        ])),
                ]),
        ])
        ->whenExtensionEnabled('flarum-mcp', fn () => [
            (new Mcp())
                ->ability('discussion.pinPosts', 'Pin posts')
                ->instructions(new PinInstructions()),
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
