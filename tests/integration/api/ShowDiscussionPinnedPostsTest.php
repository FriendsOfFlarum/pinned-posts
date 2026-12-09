<?php

/*
 * This file is part of fof/pinned-posts.
 *
 * Copyright (c) FriendsOfFlarum.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace FoF\PinnedPosts\Tests\integration\api;

use Carbon\Carbon;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use FoF\PinnedPosts\Tests\integration\SeedsDiscussion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ShowDiscussionPinnedPostsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-pinned-posts');
    }

    protected function showDiscussion(?int $actorId): array
    {
        $response = $this->send($this->request('GET', '/api/discussions/1', ['authenticatedAs' => $actorId]));

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true);
    }

    protected function pinnedIds(array $document): array
    {
        return array_column($document['data']['relationships']['pinnedPosts']['data'], 'id');
    }

    protected function included(array $document, string $type, string $id): ?array
    {
        foreach ($document['included'] ?? [] as $resource) {
            if ($resource['type'] === $type && $resource['id'] === $id) {
                return $resource;
            }
        }

        return null;
    }

    #[Test]
    public function pinned_posts_are_listed_in_discussion_order_with_their_authors_and_pinners()
    {
        $this->seedDiscussion(postOverrides: [
            3 => ['pinned_at' => Carbon::parse('2026-01-01'), 'pinned_by_user_id' => 1],
            2 => ['pinned_at' => Carbon::parse('2026-02-01'), 'pinned_by_user_id' => 4],
        ]);

        $document = $this->showDiscussion(null);

        $this->assertSame(['2', '3'], $this->pinnedIds($document));

        $post = $this->included($document, 'posts', '2');
        $this->assertTrue($post['attributes']['isPinned']);
        $this->assertArrayHasKey('contentHtml', $post['attributes']);
        $this->assertSame(['type' => 'users', 'id' => '4'], $post['relationships']['pinnedBy']['data']);
        $this->assertNotNull($this->included($document, 'users', '3'), 'author');
        $this->assertNotNull($this->included($document, 'users', '4'), 'pinner');
    }

    #[Test]
    public function a_discussion_without_pins_has_an_empty_list()
    {
        $this->seedDiscussion();

        $this->assertSame([], $this->pinnedIds($this->showDiscussion(2)));
    }

    #[Test]
    public function a_pinned_post_the_viewer_cannot_see_is_left_out()
    {
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Hidden</p></t>', 'hidden_at' => Carbon::now(), 'hidden_user_id' => 1, 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1],
            ['id' => 5, 'discussion_id' => 1, 'number' => 5, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Private</p></t>', 'is_private' => true, 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1],
        ], postOverrides: [2 => ['pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1]]);

        $document = $this->showDiscussion(2);

        $this->assertSame(['2'], $this->pinnedIds($document));
        $this->assertNull($this->included($document, 'posts', '4'));
        $this->assertNull($this->included($document, 'posts', '5'));
    }

    #[Test]
    public function an_admin_does_not_get_a_hidden_pinned_post_in_the_section_but_the_post_still_shows_it_is_pinned()
    {
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Hidden</p></t>', 'hidden_at' => Carbon::now(), 'hidden_user_id' => 1, 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1],
        ]);

        $this->assertSame([], $this->pinnedIds($this->showDiscussion(1)));

        $response = $this->send($this->request('GET', '/api/posts/4', ['authenticatedAs' => 1]));
        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertTrue(json_decode((string) $response->getBody(), true)['data']['attributes']['isPinned']);
    }

    #[Test]
    public function can_pin_posts_reflects_the_permission()
    {
        $this->seedDiscussion();

        $this->assertFalse($this->showDiscussion(null)['data']['attributes']['canPinPosts']);
        $this->assertFalse($this->showDiscussion(2)['data']['attributes']['canPinPosts']);
        $this->assertTrue($this->showDiscussion(4)['data']['attributes']['canPinPosts']);
        $this->assertTrue($this->showDiscussion(1)['data']['attributes']['canPinPosts']);
    }

    public static function viewers(): array
    {
        // Admins too: UserResource's credential checks read each included user's groups for them.
        return ['member' => [2], 'admin' => [1]];
    }

    #[Test]
    #[DataProvider('viewers')]
    public function many_pins_by_different_users_do_not_add_a_query_each(int $viewerId)
    {
        $users = [];
        $posts = [];
        foreach (range(10, 19) as $i) {
            $users[] = ['id' => $i, 'username' => "user$i", 'email' => "user$i@machine.local", 'is_email_confirmed' => 1];
            $users[] = ['id' => $i + 100, 'username' => "pinner$i", 'email' => "pinner$i@machine.local", 'is_email_confirmed' => 1];
            $posts[] = ['id' => $i, 'discussion_id' => 1, 'number' => $i, 'user_id' => $i, 'type' => 'comment', 'content' => '<t><p>Reply</p></t>', 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => $i + 100];
        }

        // The detector in TestCase::send() fails the request on an N+1.
        $this->seedDiscussion($posts, [User::class => $users]);

        $this->assertCount(10, $this->pinnedIds($this->showDiscussion($viewerId)));
    }

    #[Test]
    #[DataProvider('viewers')]
    public function a_page_of_posts_with_many_pinners_does_not_add_a_query_each(int $viewerId)
    {
        $users = [];
        $posts = [];
        foreach (range(10, 19) as $i) {
            $users[] = ['id' => $i + 100, 'username' => "pinner$i", 'email' => "pinner$i@machine.local", 'is_email_confirmed' => 1];
            $posts[] = ['id' => $i, 'discussion_id' => 1, 'number' => $i, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Reply</p></t>', 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => $i + 100];
        }
        $this->seedDiscussion($posts, [User::class => $users]);

        $response = $this->send($this->request('GET', '/api/posts', ['authenticatedAs' => $viewerId])->withQueryParams(['filter' => ['discussion' => '1']]));

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());
        $document = json_decode((string) $response->getBody(), true);
        $this->assertNotNull($this->included($document, 'users', '110'), 'the pinner is included');
    }
}
