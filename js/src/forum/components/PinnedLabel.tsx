import app from 'flarum/forum/app';
import Component, { type ComponentAttrs } from 'flarum/common/Component';
import Icon from 'flarum/common/components/Icon';
import Tooltip from 'flarum/common/components/Tooltip';
import username from 'flarum/common/helpers/username';
import type Post from 'flarum/common/models/Post';

export interface PinnedLabelAttrs extends ComponentAttrs {
  post: Post;
}

export default class PinnedLabel extends Component<PinnedLabelAttrs> {
  view() {
    const post = this.attrs.post;
    const pinnedBy = post.pinnedBy();
    const pinnedAt = post.pinnedAt();

    const label = (
      <span className="PinnedLabel">
        <Icon name="fas fa-thumbtack" />{' '}
        {pinnedBy
          ? app.translator.trans('fof-pinned-posts.forum.post.pinned_by', { username: username(pinnedBy) })
          : app.translator.trans('fof-pinned-posts.forum.post.pinned')}
      </span>
    );

    return pinnedAt ? <Tooltip text={app.translator.formatDateTime(dayjs(pinnedAt), 'core.lib.datetime_formats.fullTime')}>{label}</Tooltip> : label;
  }
}
