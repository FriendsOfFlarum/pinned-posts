import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import Icon from 'flarum/common/components/Icon';
import type Discussion from 'flarum/common/models/Discussion';
import { visiblePinnedPosts } from '../pinnedPosts';
import PinnedPostPreview from './PinnedPostPreview';

export interface PinnedPostsAttrs extends ComponentAttrs {
  discussion: Discussion;
}

export default class PinnedPosts extends Component<PinnedPostsAttrs> {
  static collapsedCount = 3;

  expanded = false;

  view() {
    const posts = visiblePinnedPosts(this.attrs.discussion);
    const collapsible = posts.length > PinnedPosts.collapsedCount;
    const shown = collapsible && !this.expanded ? posts.slice(0, PinnedPosts.collapsedCount) : posts;
    const headingId = `PinnedPosts-heading-${this.attrs.discussion.id()}`;

    return (
      <section className="PinnedPosts" aria-labelledby={headingId}>
        <h3 className="PinnedPosts-heading" id={headingId}>
          <Icon name="fas fa-thumbtack" /> {app.translator.trans('fof-pinned-posts.forum.pinned_posts.heading', { count: posts.length })}
        </h3>
        <ul className="PinnedPosts-list">
          {shown.map((post) => (
            <li key={post.id()}>
              <PinnedPostPreview post={post} />
            </li>
          ))}
        </ul>
        {collapsible && (
          <Button
            className="Button Button--link PinnedPosts-toggle"
            aria-expanded={this.expanded ? 'true' : 'false'}
            onclick={() => (this.expanded = !this.expanded)}
          >
            {this.expanded
              ? app.translator.trans('fof-pinned-posts.forum.pinned_posts.show_less_button')
              : app.translator.trans('fof-pinned-posts.forum.pinned_posts.show_more_button', {
                  count: posts.length - PinnedPosts.collapsedCount,
                })}
          </Button>
        )}
      </section>
    );
  }
}
