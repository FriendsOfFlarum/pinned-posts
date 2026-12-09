import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import type ItemList from 'flarum/common/utils/ItemList';
import addPinControl from './addPinControl';
import addPinnedLabel from './addPinnedLabel';
import addPinnedPostsSection from './addPinnedPostsSection';
import extendRealtime from './extendRealtime';
import PostPinnedNotification from './components/PostPinnedNotification';

export * from './components';
export { default as extend } from './extend';

app.initializers.add('fof-pinned-posts', () => {
  app.notificationComponents.postPinned = PostPinnedNotification;

  // NotificationGrid is lazily loaded, so it's extended by its path rather than imported.
  extend('flarum/forum/components/NotificationGrid', 'notificationTypes', function (items: ItemList<any>) {
    items.add('postPinned', {
      name: 'postPinned',
      icon: 'fas fa-thumbtack',
      label: app.translator.trans('fof-pinned-posts.forum.settings.notify_post_pinned_label'),
    });
  });

  addPinControl();
  addPinnedLabel();
  addPinnedPostsSection();

  if ('flarum-realtime' in flarum.extensions) {
    extendRealtime();
  }
});
