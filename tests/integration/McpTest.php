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

use Flarum\Discussion\Discussion;
use Flarum\Group\Group;
use Flarum\Mcp\Testing\McpTestCase;
use Flarum\Tags\Tag;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class McpTest extends McpTestCase
{
    use SeedsDiscussion;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-tags', 'fof-pinned-posts');

        // User 3 may pin in the Staff tag only, where discussion 2 is.
        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 2, 'number' => 1, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>Staff first post</p></t>'],
            ['id' => 5, 'discussion_id' => 2, 'number' => 2, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>Staff reply</p></t>'],
        ], [
            Discussion::class => [
                ['id' => 2, 'title' => 'Staff only', 'user_id' => 1, 'first_post_id' => 4, 'comment_count' => 2, 'last_post_number' => 2],
            ],
            Tag::class => [
                ['id' => 1, 'name' => 'Staff', 'slug' => 'staff', 'position' => 0, 'is_restricted' => true],
                ['id' => 2, 'name' => 'General', 'slug' => 'general', 'position' => 1],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 2],
                ['discussion_id' => 2, 'tag_id' => 1],
            ],
            Group::class => [
                ['id' => 5, 'name_singular' => 'Helper', 'name_plural' => 'Helpers'],
            ],
            'group_user' => [
                ['user_id' => 3, 'group_id' => 5],
            ],
            'group_permission' => [
                ['group_id' => 5, 'permission' => 'tag1.viewForum'],
                ['group_id' => 5, 'permission' => 'tag1.discussion.pinPosts'],
            ],
        ]);
    }

    protected function pinThroughMcp(int $postId, bool $pinned, int $userId): ResponseInterface
    {
        return $this->callTool(
            'update_resource',
            ['type' => 'posts', 'id' => (string) $postId, 'attributes' => ['isPinned' => $pinned]],
            $this->bearer($this->developerToken($userId))
        );
    }

    /**
     * @return array{ability: ?string, instructions: ?string}
     */
    protected function toldAboutPinning(int $userId): array
    {
        $overview = json_decode($this->rpcResult($this->modern(
            'resources/read',
            ['uri' => 'flarum://forum'],
            $this->bearer($this->developerToken($userId)),
            'flarum://forum'
        ))['contents'][0]['text'], true);

        return [
            'ability'      => array_column($overview['you']['can'], 'label', 'ability')['discussion.pinPosts'] ?? null,
            'instructions' => array_column($overview['extensions'], 'instructions', 'id')['fof-pinned-posts'] ?? null,
        ];
    }

    #[Test]
    public function moderators_are_told_how_to_pin()
    {
        $told = $this->toldAboutPinning(4);

        $this->assertSame('Pin posts', $told['ability']);
        $this->assertStringContainsString('update_resource on posts with {"isPinned": true} or false', (string) $told['instructions']);
    }

    #[Test]
    public function members_who_can_pin_in_some_tags_are_told_how_to()
    {
        $told = $this->toldAboutPinning(3);

        $this->assertSame('Pin posts (in some tags)', $told['ability']);
        $this->assertStringContainsString('update_resource on posts with {"isPinned": true} or false', (string) $told['instructions']);
    }

    #[Test]
    public function members_who_cannot_pin_are_not_told_about_it()
    {
        $this->assertSame(['ability' => null, 'instructions' => null], $this->toldAboutPinning(2));
    }

    #[Test]
    public function the_note_reaches_the_assistant_when_it_connects()
    {
        $instructions = $this->rpcResult($this->modern('server/discover', [], $this->bearer($this->developerToken(4))))['instructions'];

        $this->assertStringContainsString('{"isPinned": true}', $instructions);
    }

    #[Test]
    public function a_moderator_can_pin_and_unpin_as_instructed()
    {
        $this->assertTrue($this->toolOutput($this->pinThroughMcp(2, true, 4))['data']['isPinned']);
        $this->assertNotNull($this->pinnedAt(2));

        $this->assertFalse($this->toolOutput($this->pinThroughMcp(2, false, 4))['data']['isPinned']);
        $this->assertNull($this->pinnedAt(2));
    }

    #[Test]
    public function pinned_posts_can_be_listed_as_instructed()
    {
        $this->toolOutput($this->pinThroughMcp(2, true, 4));

        $this->assertStringContainsString(
            'list_resources on posts with filter {"discussion": "<ID>", "pinned": "true"}',
            (string) $this->toldAboutPinning(4)['instructions']
        );

        $posts = $this->toolOutput($this->callTool(
            'list_resources',
            ['type' => 'posts', 'filter' => ['discussion' => '1', 'pinned' => 'true']],
            $this->bearer($this->developerToken(4))
        ));

        $this->assertSame(['2'], array_column($posts['data'], 'id'));
    }

    #[Test]
    public function a_tag_scoped_grant_pins_in_that_tag_only()
    {
        $this->toolOutput($this->pinThroughMcp(5, true, 3));
        $this->assertNotNull($this->pinnedAt(5));

        $refused = $this->toolOutput($this->pinThroughMcp(2, true, 3), expectError: true);
        $this->assertSame('You do not have permission to do that.', $refused['error']);
        $this->assertNull($this->pinnedAt(2));
    }

    #[Test]
    public function a_member_without_the_permission_cannot_pin()
    {
        $refused = $this->toolOutput($this->pinThroughMcp(2, true, 2), expectError: true);

        $this->assertSame('You do not have permission to do that.', $refused['error']);
        $this->assertNull($this->pinnedAt(2));
    }
}
