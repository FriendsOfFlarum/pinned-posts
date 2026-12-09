import type Discussion from 'flarum/common/models/Discussion';
import type Post from 'flarum/common/models/Post';

export function visiblePinnedPosts(discussion: Discussion): Post[] {
  const posts = discussion.pinnedPosts() || [];
  // Realtime takes a post the viewer can no longer see out of postIds, but not out of pinnedPosts.
  const streamIds = discussion.postIds();

  return posts
    .filter((post): post is Post => !!post && !!post.isPinned() && !post.isHidden() && streamIds.includes(post.id()!))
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
