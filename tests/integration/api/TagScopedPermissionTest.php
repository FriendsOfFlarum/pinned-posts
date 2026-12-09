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

use Flarum\Group\Group;
use Flarum\Tags\Tag;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use FoF\PinnedPosts\Tests\integration\SeedsDiscussion;
use PHPUnit\Framework\Attributes\Test;

class TagScopedPermissionTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'fof-pinned-posts');
    }

    protected function seedRestrictedTag(array $permissions): void
    {
        $this->seedDiscussion([], [
            Tag::class => [
                ['id' => 1, 'name' => 'Staff', 'slug' => 'staff', 'position' => 0, 'is_restricted' => true],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
            ],
            Group::class => [
                ['id' => 5, 'name_singular' => 'Helper', 'name_plural' => 'Helpers'],
            ],
            'group_user' => [
                ['user_id' => 3, 'group_id' => 5],
            ],
            'group_permission' => array_merge([
                ['group_id' => 3, 'permission' => 'tag1.viewForum'],
                ['group_id' => 4, 'permission' => 'tag1.viewForum'],
            ], $permissions),
        ]);
    }

    #[Test]
    public function a_global_moderator_cannot_pin_in_a_restricted_tag_without_its_permission()
    {
        $this->seedRestrictedTag([]);

        $this->assertEquals(403, $this->setPinned(2, true, 4)->getStatusCode());
        $this->assertNull($this->pinnedAt(2));
    }

    #[Test]
    public function a_group_granted_the_tag_permission_can_pin_there()
    {
        $this->seedRestrictedTag([
            ['group_id' => 5, 'permission' => 'tag1.discussion.pinPosts'],
        ]);

        $response = $this->setPinned(3, true, 3);

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertNotNull($this->pinnedAt(3));
    }
}
