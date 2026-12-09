import app from 'flarum/forum/app';
import Notification from 'flarum/forum/components/Notification';
import { truncate } from 'flarum/common/utils/string';
import type Post from 'flarum/common/models/Post';

export default class PostPinnedNotification extends Notification {
  icon() {
    return 'fas fa-thumbtack';
  }

  href() {
    return app.route.post(this.attrs.notification.subject() as Post);
  }

  content() {
    return app.translator.trans('fof-pinned-posts.forum.notifications.post_pinned_text', {
      user: this.attrs.notification.fromUser(),
    });
  }

  excerpt() {
    return truncate((this.attrs.notification.subject() as Post).contentPlain() || '', 200);
  }
}
