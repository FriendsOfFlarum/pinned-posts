import type Discussion from 'flarum/common/models/Discussion';
import type Post from 'flarum/common/models/Post';

/** The post fof/best-answer shows in the first post, if it's enabled and showing one. */
function shownBestAnswer(discussion: Discussion): Post | null {
  const { bestAnswerPost } = discussion as Discussion & { bestAnswerPost?: () => Post | false | undefined };
  const firstPost = discussion.firstPost();

  // The same conditions as fof/best-answer, which shows it only in a visible post number 1.
  if (!bestAnswerPost || !discussion.attribute('hasBestAnswer')) return null;
  if (!firstPost || firstPost.number() !== 1 || firstPost.isHidden()) return null;

  return bestAnswerPost.call(discussion) || null;
}

export function visiblePinnedPosts(discussion: Discussion): Post[] {
  const posts = discussion.pinnedPosts() || [];
  // Realtime takes a post the viewer can no longer see out of postIds, but not out of pinnedPosts.
  const streamIds = discussion.postIds();
  const bestAnswer = shownBestAnswer(discussion);

  return posts
    .filter((post): post is Post => !!post && post !== bestAnswer && !!post.isPinned() && !post.isHidden() && streamIds.includes(post.id()!))
    .sort((a, b) => a.number() - b.number());
}

export function isFirstPost(post: Post): boolean {
  const discussion = post.discussion();

  const firstPost = discussion && discussion.data.relationships?.firstPost?.data;

  return !!firstPost && !Array.isArray(firstPost) && firstPost.id === post.id();
}

export function canTogglePin(post: Post): boolean {
  const discussion = post.discussion();

  if (!discussion || !discussion.canPinPosts() || post.contentType() !== 'comment' || isFirstPost(post)) return false;

  if (post.isPinned()) return true;

  // isApproved comes from flarum/approval and is undefined without it.
  return !post.isHidden() && post.attribute('isApproved') !== false;
}

export function syncPinnedRelationship(discussion: Discussion, post: Post): void {
  const relationships = (discussion.data.relationships ??= {});
  const pinned = ((relationships.pinnedPosts as { data: { type: string; id: string }[] } | undefined) ??= { data: [] }).data.filter(
    (identifier) => identifier.id !== post.id()
  );

  if (post.isPinned()) {
    pinned.push({ type: 'posts', id: post.id()! });
  }

  relationships.pinnedPosts = { data: pinned };
  discussion.freshness = new Date();
}
