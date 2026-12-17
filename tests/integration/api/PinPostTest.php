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
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use FoF\PinnedPosts\Tests\integration\SeedsDiscussion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class PinPostTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-pinned-posts');
    }

    public static function pinners(): array
    {
        return ['admin' => [1], 'moderator' => [4]];
    }

    #[Test]
    #[DataProvider('pinners')]
    public function admins_and_moderators_can_pin_a_reply(int $actorId)
    {
        $this->seedDiscussion();

        $response = $this->setPinned(2, true, $actorId);

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());

        $document = json_decode((string) $response->getBody(), true);
        $this->assertTrue($document['data']['attributes']['isPinned']);
        $this->assertArrayHasKey('pinnedAt', $document['data']['attributes']);
        $this->assertSame(['type' => 'users', 'id' => (string) $actorId], $document['data']['relationships']['pinnedBy']['data']);

        $post = Post::find(2);
        $this->assertNotNull($post->pinned_at);
        $this->assertSame($actorId, $post->pinned_by_user_id);
    }

    #[Test]
    public function a_member_cannot_pin_even_their_own_discussions_reply()
    {
        $this->seedDiscussion();

        $response = $this->setPinned(2, true, 2);

        $this->assertEquals(403, $response->getStatusCode());
        $this->assertNull($this->pinnedAt(2));
    }

    #[Test]
    public function a_guest_cannot_pin()
    {
        $this->seedDiscussion();

        $response = $this->setPinned(2, true, null);

        // A guest's PATCH is stopped by the CSRF check before authentication.
        $this->assertEquals(400, $response->getStatusCode());
        $this->assertNull($this->pinnedAt(2));
    }

    #[Test]
    public function a_moderator_can_unpin_a_post_someone_else_pinned()
    {
        $this->seedDiscussion(postOverrides: [2 => ['pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1]]);

        $response = $this->setPinned(2, false, 4);

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertFalse(json_decode((string) $response->getBody(), true)['data']['attributes']['isPinned']);

        $post = Post::find(2);
        $this->assertNull($post->pinned_at);
        $this->assertNull($post->pinned_by_user_id);
    }

    #[Test]
    public function pinning_a_pinned_post_again_keeps_who_pinned_it_and_when()
    {
        $pinnedAt = Carbon::parse('2026-01-01 10:00:00');
        $this->seedDiscussion(postOverrides: [2 => ['pinned_at' => $pinnedAt, 'pinned_by_user_id' => 1]]);

        $response = $this->setPinned(2, true, 4);

        $this->assertEquals(200, $response->getStatusCode());
        $post = Post::find(2);
        $this->assertSame(1, $post->pinned_by_user_id);
        $this->assertTrue($pinnedAt->equalTo($post->pinned_at));
    }

    #[Test]
    public function the_first_post_cannot_be_pinned()
    {
        $this->seedDiscussion();

        $response = $this->setPinned(1, true, 1);

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertNull($this->pinnedAt(1));
    }

    #[Test]
    public function an_event_post_cannot_be_pinned()
    {
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 1, 'type' => 'discussionRenamed', 'content' => '["Old","New"]'],
        ]);

        $response = $this->setPinned(4, true, 1);

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertNull($this->pinnedAt(4));
    }

    #[Test]
    public function a_hidden_post_cannot_be_pinned()
    {
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Hidden</p></t>', 'hidden_at' => Carbon::now(), 'hidden_user_id' => 1],
        ]);

        $response = $this->setPinned(4, true, 1);

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertNull($this->pinnedAt(4));
    }

    #[Test]
    public function a_hidden_pinned_post_can_still_be_unpinned()
    {
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Hidden</p></t>', 'hidden_at' => Carbon::now(), 'hidden_user_id' => 1, 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1],
        ]);

        $response = $this->setPinned(4, false, 1);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertNull($this->pinnedAt(4));
    }

    #[Test]
    public function no_more_than_the_limit_can_be_pinned()
    {
        $this->setting('fof-pinned-posts.max_per_discussion', '2');
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Fourth</p></t>'],
        ]);

        $this->assertEquals(200, $this->setPinned(2, true, 1)->getStatusCode());
        $this->assertEquals(200, $this->setPinned(3, true, 1)->getStatusCode());

        $response = $this->setPinned(4, true, 1);

        $this->assertEquals(422, $response->getStatusCode());
        $this->assertStringContainsString('2 pinned posts', (string) $response->getBody());
        $this->assertNull($this->pinnedAt(4));
    }

    #[Test]
    public function hidden_pinned_posts_do_not_count_toward_the_limit()
    {
        $this->setting('fof-pinned-posts.max_per_discussion', '1');
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Hidden</p></t>', 'hidden_at' => Carbon::now(), 'hidden_user_id' => 1, 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1],
        ]);

        $this->assertEquals(200, $this->setPinned(2, true, 1)->getStatusCode());
    }

    #[Test]
    public function pins_the_moderator_cannot_see_do_not_count_toward_the_limit()
    {
        $this->setting('fof-pinned-posts.max_per_discussion', '1');
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Private</p></t>', 'is_private' => true, 'pinned_at' => Carbon::now(), 'pinned_by_user_id' => 1],
        ]);

        $this->assertEquals(200, $this->setPinned(2, true, 4)->getStatusCode());
    }

    #[Test]
    public function the_limit_defaults_to_five()
    {
        $posts = [];
        foreach (range(4, 9) as $id) {
            $posts[] = ['id' => $id, 'discussion_id' => 1, 'number' => $id, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Reply</p></t>'];
        }
        $this->seedDiscussion($posts);

        foreach (range(2, 6) as $id) {
            $this->assertEquals(200, $this->setPinned($id, true, 1)->getStatusCode());
        }

        $this->assertEquals(422, $this->setPinned(7, true, 1)->getStatusCode());
    }

    #[Test]
    public function pinning_does_not_mark_the_post_as_edited()
    {
        $this->seedDiscussion();

        $this->setPinned(2, true, 1);

        $post = Post::find(2);
        $this->assertNull($post->edited_at);
        $this->assertNull($post->edited_user_id);
    }

    #[Test]
    public function deleting_the_user_who_pinned_a_post_keeps_the_pin()
    {
        $this->seedDiscussion();
        $this->setPinned(2, true, 4);

        $response = $this->send($this->request('DELETE', '/api/users/4', ['authenticatedAs' => 1, 'json' => []]));

        $this->assertEquals(204, $response->getStatusCode());
        $post = Post::find(2);
        $this->assertNotNull($post->pinned_at);
        $this->assertNull($post->pinned_by_user_id);
    }
}
