import app from 'flarum/forum/app';
import Notification from 'flarum/forum/components/Notification';
import { truncate } from 'flarum/common/utils/string';
import type Post from 'flarum/common/models/Post';

export default class PostPinnedNotification extends Notification {
  icon() {
    return 'fas fa-thumbtack';
  }

  href() {
    const post = this.attrs.notification.subject() as Post | false | undefined;

    return post ? app.route.post(post) : app.route('index');
  }

  content() {
    return app.translator.trans('fof-pinned-posts.forum.notifications.post_pinned_text', {
      user: this.attrs.notification.fromUser(),
    });
  }

  excerpt() {
    const post = this.attrs.notification.subject() as Post | false | undefined;

    return truncate((post && post.contentPlain()) || '', 200);
  }
}
