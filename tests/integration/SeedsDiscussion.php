<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Tests\integration;

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\User\User;
use Psr\Http\Message\ResponseInterface;

/**
 * Discussion 1 by the normal user (2), with replies from user 3 and a moderator (4).
 */
trait SeedsDiscussion
{
    protected function seedDiscussion(array $extraPosts = [], array $extra = [], array $postOverrides = []): void
    {
        $posts = array_merge([
            ['id' => 1, 'discussion_id' => 1, 'number' => 1, 'user_id' => 2, 'type' => 'comment', 'content' => '<t><p>First post</p></t>'],
            ['id' => 2, 'discussion_id' => 1, 'number' => 2, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>A reply</p></t>'],
            ['id' => 3, 'discussion_id' => 1, 'number' => 3, 'user_id' => 4, 'type' => 'comment', 'content' => '<t><p>The moderator\'s reply</p></t>'],
        ], $extraPosts);

        foreach ($posts as &$post) {
            $post = array_merge($post, $postOverrides[$post['id']] ?? []);
        }
        unset($post);

        $this->prepareDatabase(array_merge_recursive([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'replier', 'email' => 'replier@machine.local', 'is_email_confirmed' => 1],
                ['id' => 4, 'username' => 'moderator', 'email' => 'moderator@machine.local', 'is_email_confirmed' => 1],
            ],
            'group_user' => [
                ['user_id' => 4, 'group_id' => 4],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Pinned posts', 'user_id' => 2, 'first_post_id' => 1, 'comment_count' => 3, 'last_post_number' => 3, 'created_at' => Carbon::now()],
            ],
            Post::class => $posts,
        ], $extra));
    }

    protected function setPinned(int $postId, bool $pinned, ?int $actorId): ResponseInterface
    {
        return $this->send($this->request('PATCH', "/api/posts/$postId", [
            'json' => ['data' => ['type' => 'posts', 'id' => (string) $postId, 'attributes' => ['isPinned' => $pinned]]],
            'authenticatedAs' => $actorId,
        ]));
    }

    protected function pinnedAt(int $postId): mixed
    {
        return Post::query()->whereKey($postId)->value('pinned_at');
    }
}
