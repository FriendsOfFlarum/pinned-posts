import { extend } from 'flarum/common/extend';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import PinnedPosts from './components/PinnedPosts';
import { visiblePinnedPosts } from './pinnedPosts';

export default function addPinnedPostsSection() {
  // PostStream is a lazily loaded chunk, so it's extended by its path rather than imported.
  extend('flarum/forum/components/PostStream', 'afterFirstPostItems', function (this: any, items: ItemList<Mithril.Children>) {
    const discussion = this.discussion;

    if (visiblePinnedPosts(discussion).length) {
      items.add('pinnedPosts', <PinnedPosts discussion={discussion} />, 50);
    }
  });
}
