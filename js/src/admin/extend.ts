import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';

export default [
  new Extend.Admin()
    .permission(
      () => ({
        icon: 'fas fa-thumbtack',
        label: app.translator.trans('fof-pinned-posts.admin.permissions.pin_posts_label'),
        permission: 'discussion.pinPosts',
        tagScoped: true,
      }),
      'moderate',
      90
    )
    .setting(() => ({
      type: 'number',
      setting: 'fof-pinned-posts.max_per_discussion',
      label: app.translator.trans('fof-pinned-posts.admin.settings.max_per_discussion_label'),
      help: app.translator.trans('fof-pinned-posts.admin.settings.max_per_discussion_help'),
      min: 1,
    })),
];
