import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Button from 'flarum/common/components/Button';
import PostControls from 'flarum/forum/utils/PostControls';
import type Post from 'flarum/common/models/Post';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import { canTogglePin, syncPinnedRelationship } from './pinnedPosts';

export function togglePin(post: Post): Promise<void> {
  return post.save({ isPinned: !post.isPinned() }).then(
    () => {
      const discussion = post.discussion();

      if (discussion) syncPinnedRelationship(discussion, post);

      m.redraw();
    },
    // The request layer has already shown the error alert.
    () => {}
  );
}

export default function addPinControl() {
  extend(PostControls, 'moderationControls', function (items: ItemList<Mithril.Children>, post: Post) {
    if (!canTogglePin(post)) return;

    const pinned = !!post.isPinned();

    items.add(
      'pin',
      <Button icon="fas fa-thumbtack" onclick={() => togglePin(post)}>
        {app.translator.trans(`fof-pinned-posts.forum.post_controls.${pinned ? 'unpin' : 'pin'}_button`)}
      </Button>
    );
  });
}
