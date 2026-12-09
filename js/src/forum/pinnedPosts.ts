import type Discussion from 'flarum/common/models/Discussion';
import type Post from 'flarum/common/models/Post';

/**
 * The discussion's pinned posts the viewer should see, in discussion order.
 */
export function visiblePinnedPosts(discussion: Discussion): Post[] {
  const posts = discussion.pinnedPosts() || [];

  return posts.filter((post): post is Post => !!post && !!post.isPinned() && !post.isHidden()).sort((a, b) => a.number() - b.number());
}

export function isFirstPost(post: Post): boolean {
  const discussion = post.discussion();

  const firstPost = discussion && discussion.data.relationships?.firstPost?.data;

  return !!firstPost && !Array.isArray(firstPost) && firstPost.id === post.id();
}

export function canTogglePin(post: Post): boolean {
  const discussion = post.discussion();

  if (!discussion || !discussion.canPinPosts() || post.contentType() !== 'comment' || isFirstPost(post)) return false;

  // A hidden post can't be pinned, but one already pinned can still be unpinned.
  return !post.isHidden() || !!post.isPinned();
}

/**
 * Mirror a pin or unpin in the discussion's pinnedPosts relationship, so the
 * section under the first post updates without reloading the discussion.
 */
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
