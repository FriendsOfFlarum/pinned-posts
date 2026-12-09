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
use Flarum\Notification\Notification;
use Flarum\Tags\Tag;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use FoF\PinnedPosts\Tests\integration\SeedsDiscussion;
use PHPUnit\Framework\Attributes\Test;

class RestrictedAccessTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'flarum-flags', 'flarum-approval', 'fof-pinned-posts');
    }

    #[Test]
    public function an_author_who_lost_access_to_the_discussion_is_not_notified()
    {
        // Only moderators can see the restricted tag, so the reply's author (3) no longer can.
        $this->seedDiscussion([], [
            Tag::class => [['id' => 1, 'name' => 'Staff', 'slug' => 'staff', 'position' => 0, 'is_restricted' => true]],
            'discussion_tag' => [['discussion_id' => 1, 'tag_id' => 1]],
            'group_permission' => [
                ['group_id' => 4, 'permission' => 'tag1.viewForum'],
                ['group_id' => 4, 'permission' => 'tag1.discussion.pinPosts'],
            ],
        ]);

        $this->assertEquals(200, $this->setPinned(2, true, 4)->getStatusCode());
        $this->assertSame(0, Notification::query()->where('type', 'postPinned')->count());
    }

    #[Test]
    public function a_reply_awaiting_approval_cannot_be_pinned()
    {
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 3, 'type' => 'comment', 'content' => '<t><p>Pending</p></t>', 'is_approved' => false],
        ]);

        $response = $this->setPinned(4, true, 1);

        $this->assertEquals(422, $response->getStatusCode(), (string) $response->getBody());
        $this->assertNull($this->pinnedAt(4));
    }
}
