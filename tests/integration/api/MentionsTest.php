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
use PHPUnit\Framework\Attributes\Test;

class MentionsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsDiscussion;

    public function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-mentions', 'fof-pinned-posts');
    }

    protected function queriesToShowDiscussion(int $expectedPins): int
    {
        $count = 0;
        $this->database()->listen(function () use (&$count) {
            $count++;
        });

        $response = $this->send($this->request('GET', '/api/discussions/1', ['authenticatedAs' => 2]));

        $this->assertEquals(200, $response->getStatusCode(), (string) $response->getBody());
        $document = json_decode((string) $response->getBody(), true);
        $this->assertCount($expectedPins, $document['data']['relationships']['pinnedPosts']['data']);

        return $count;
    }

    #[Test]
    public function mentions_in_pinned_posts_are_looked_up_once_for_all_of_them()
    {
        $posts = [];
        $userMentions = [];
        $postMentions = [];
        foreach (range(10, 16) as $id) {
            $posts[] = [
                'id'        => $id, 'discussion_id' => 1, 'number' => $id, 'user_id' => 3, 'type' => 'comment',
                'content'   => '<r><p><POSTMENTION discussionid="1" displayname="replier" id="2" number="2">@replier#2</POSTMENTION> <USERMENTION displayname="normal" id="2">@normal</USERMENTION> agreed</p></r>',
                'pinned_at' => Carbon::now(), 'pinned_by_user_id' => 4,
            ];
            $userMentions[] = ['post_id' => $id, 'mentions_user_id' => 2];
            $postMentions[] = ['post_id' => $id, 'mentions_post_id' => 2];
        }
        $this->seedDiscussion($posts, ['post_mentions_user' => $userMentions, 'post_mentions_post' => $postMentions]);

        // Uncounted: the first request also pays for one-off lookups such as settings and permissions.
        $this->queriesToShowDiscussion(7);
        $withSeven = $this->queriesToShowDiscussion(7);

        Post::query()->whereIn('id', [12, 13, 14, 15, 16])->update(['pinned_at' => null, 'pinned_by_user_id' => null]);

        // The repeated-query detector only warns about mentions' findMany() lookups, so the queries are counted.
        $this->assertEquals($this->queriesToShowDiscussion(2), $withSeven);
    }
}
