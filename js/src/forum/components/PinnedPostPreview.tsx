import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Avatar from 'flarum/common/components/Avatar';
import Link from 'flarum/common/components/Link';
import humanTime from 'flarum/common/helpers/humanTime';
import username from 'flarum/common/helpers/username';
import type Post from 'flarum/common/models/Post';
import PinnedLabel from './PinnedLabel';

export interface PinnedPostPreviewAttrs extends ComponentAttrs {
  post: Post;
}

export default class PinnedPostPreview extends Component<PinnedPostPreviewAttrs> {
  view() {
    const post = this.attrs.post;
    const user = post.user();

    return (
      <article className="PinnedPostPreview">
        <Link className="PinnedPostPreview-link" href={app.route.post(post)}>
          <header className="PinnedPostPreview-header">
            <Avatar user={user || null} className="PinnedPostPreview-avatar" />
            <span className="PinnedPostPreview-username">{username(user)}</span>
            <span className="PinnedPostPreview-time">{humanTime(post.createdAt())}</span>
          </header>
          <p className="PinnedPostPreview-excerpt">{post.contentPlain()}</p>
        </Link>
        <footer className="PinnedPostPreview-footer">
          <PinnedLabel post={post} />
          <Link className="Button Button--link PinnedPostPreview-jump" href={app.route.post(post)}>
            {app.translator.trans('fof-pinned-posts.forum.pinned_posts.jump_button')}
          </Link>
        </footer>
      </article>
    );
  }
}
