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

use Flarum\Audit\AuditLog;
use Flarum\Audit\AuditLogger;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class AuditTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        AuditLogger::$testMode = true;

        $this->extension('flarum-audit', 'fof-pinned-posts');
    }

    #[Test]
    public function pinning_and_unpinning_are_logged()
    {
        $this->seedDiscussion([], ['audit_log' => []]);

        $this->assertEquals(200, $this->setPinned(2, true, 4)->getStatusCode());
        $this->assertEquals(200, $this->setPinned(2, false, 1)->getStatusCode());

        $logs = AuditLog::query()->whereIn('action', ['post.pinned', 'post.unpinned'])->orderBy('id')->get();

        $this->assertSame(['post.pinned', 'post.unpinned'], $logs->pluck('action')->all());
        $this->assertSame([4, 1], $logs->pluck('actor_id')->all());
        $this->assertEquals(['discussion_id' => 1, 'post_id' => 2], $logs[0]->payload);
    }
}
