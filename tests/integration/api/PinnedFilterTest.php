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

use Flarum\Discussion\Discussion;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use FoF\PinnedPosts\Tests\integration\SeedsDiscussion;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class PinnedFilterTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-pinned-posts');

        $pinned = ['type' => 'comment', 'content' => '<t><p>Pinned</p></t>', 'user_id' => 3, 'pinned_at' => '2026-12-01 00:00:00', 'pinned_by_user_id' => 4];

        $this->seedDiscussion([
            ['id' => 4, 'discussion_id' => 1, 'number' => 4] + $pinned,
            ['id' => 5, 'discussion_id' => 1, 'number' => 5, 'hidden_at' => '2026-12-02 00:00:00', 'hidden_user_id' => 4] + $pinned,
            ['id' => 6, 'discussion_id' => 1, 'number' => 6, 'is_private' => true] + $pinned,
            ['id' => 7, 'discussion_id' => 2, 'number' => 1] + $pinned,
        ], [
            Discussion::class => [
                ['id' => 2, 'title' => 'Another discussion', 'user_id' => 2, 'first_post_id' => 7, 'comment_count' => 1, 'last_post_number' => 1],
            ],
        ], [2 => ['pinned_at' => '2026-12-03 00:00:00', 'pinned_by_user_id' => 4]]);
    }

    /**
     * @return list<string>
     */
    protected function postIds(array $filter, ?int $actorId): array
    {
        $response = $this->send(
            $this->request('GET', '/api/posts', ['authenticatedAs' => $actorId])->withQueryParams(['filter' => $filter])
        );

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());

        return array_column(json_decode((string) $response->getBody(), true)['data'], 'id');
    }

    public static function actors(): array
    {
        return ['guest' => [null], 'member' => [2], 'moderator, who can see the hidden post' => [4]];
    }

    #[Test]
    #[DataProvider('actors')]
    public function it_lists_the_visible_pinned_posts_of_a_discussion_in_order(?int $actorId)
    {
        $this->assertSame(['2', '4'], $this->postIds(['discussion' => '1', 'pinned' => 'true'], $actorId));
    }

    #[Test]
    public function it_works_across_discussions()
    {
        $this->assertEqualsCanonicalizing(['2', '4', '7'], $this->postIds(['pinned' => '1'], 2));
    }

    public static function negations(): array
    {
        return [
            'negated key'  => [['-pinned' => 'true']],
            'false'        => [['pinned' => 'false']],
            'zero'         => [['pinned' => '0']],
            'empty string' => [['pinned' => '']],
        ];
    }

    #[Test]
    #[DataProvider('negations')]
    public function it_can_list_the_posts_that_are_not_pinned(array $filter)
    {
        $this->assertSame(['1', '3'], $this->postIds(['discussion' => '1'] + $filter, 2));
    }

    #[Test]
    public function negating_false_lists_the_pinned_posts()
    {
        $this->assertSame(['2', '4'], $this->postIds(['discussion' => '1', '-pinned' => 'false'], 2));
    }

    #[Test]
    public function a_hidden_pinned_post_counts_as_not_pinned()
    {
        $this->assertSame(['1', '3', '5'], $this->postIds(['discussion' => '1', '-pinned' => 'true'], 4));
    }
}
