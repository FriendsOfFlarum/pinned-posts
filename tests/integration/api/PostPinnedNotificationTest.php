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

use Flarum\Notification\Notification;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use FoF\PinnedPosts\Tests\integration\SeedsDiscussion;
use PHPUnit\Framework\Attributes\Test;

class PostPinnedNotificationTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-pinned-posts');
    }

    protected function notificationsFor(int $userId)
    {
        return Notification::query()->where('user_id', $userId)->where('type', 'postPinned')->get();
    }

    #[Test]
    public function the_author_is_notified_when_their_post_is_pinned()
    {
        $this->seedDiscussion();

        $this->setPinned(2, true, 4);

        $notifications = $this->notificationsFor(3);
        $this->assertCount(1, $notifications);
        $this->assertSame(2, $notifications[0]->subject_id);
        $this->assertSame(4, $notifications[0]->from_user_id);
        $this->assertFalse((bool) $notifications[0]->is_deleted);
    }

    #[Test]
    public function the_author_sees_the_notification_in_their_list()
    {
        $this->seedDiscussion();
        $this->setPinned(2, true, 4);

        $response = $this->send($this->request('GET', '/api/notifications', ['authenticatedAs' => 3]));

        $this->assertEquals(200, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true)['data'];
        $this->assertSame(['postPinned'], array_column(array_column($data, 'attributes'), 'contentType'));
    }

    #[Test]
    public function unpinning_withdraws_the_notification_after_the_pinner_was_deleted()
    {
        $this->seedDiscussion();

        if ($this->database()->getDriverName() === 'sqlite') {
            $this->markTestSkipped('notifications.from_user_id is cleared by a foreign key, which flarum/testing disables on SQLite.');
        }

        $this->setPinned(2, true, 4);
        $this->send($this->request('DELETE', '/api/users/4', ['authenticatedAs' => 1, 'json' => []]));

        $this->setPinned(2, false, 1);

        $notifications = $this->notificationsFor(3);
        $this->assertCount(1, $notifications);
        $this->assertTrue((bool) $notifications[0]->is_deleted);
    }

    #[Test]
    public function pinning_your_own_post_sends_no_notification()
    {
        $this->seedDiscussion();

        $this->setPinned(3, true, 4);

        $this->assertCount(0, $this->notificationsFor(4));
    }

    #[Test]
    public function unpinning_withdraws_the_notification_even_when_someone_else_unpins()
    {
        $this->seedDiscussion();
        $this->setPinned(2, true, 4);

        $this->setPinned(2, false, 1);

        $notifications = $this->notificationsFor(3);
        $this->assertCount(1, $notifications);
        $this->assertTrue((bool) $notifications[0]->is_deleted);
    }

    #[Test]
    public function pinning_again_restores_the_notification()
    {
        $this->seedDiscussion();
        $this->setPinned(2, true, 4);
        $this->setPinned(2, false, 4);

        $this->setPinned(2, true, 4);

        $notifications = $this->notificationsFor(3);
        $this->assertCount(1, $notifications);
        $this->assertFalse((bool) $notifications[0]->is_deleted);
    }
}
