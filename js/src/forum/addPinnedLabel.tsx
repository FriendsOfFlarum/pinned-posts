import { extend } from 'flarum/common/extend';
import classList from 'flarum/common/utils/classList';
import CommentPost from 'flarum/forum/components/CommentPost';
import PinnedLabel from './components/PinnedLabel';

export default function addPinnedLabel() {
  extend(CommentPost.prototype, 'elementAttrs', function (attrs) {
    if (this.attrs.post.isPinned()) {
      attrs.className = classList(attrs.className, 'Post--pinned');
    }
  });

  extend(CommentPost.prototype, 'headerItems', function (items) {
    const post = this.attrs.post;

    if (post.isPinned() && !post.isHidden()) {
      items.add('pinned', <PinnedLabel post={post} />, -10);
    }
  });
}
