import Extend from 'flarum/common/extenders';
import Model from 'flarum/common/Model';
import Discussion from 'flarum/common/models/Discussion';
import Post from 'flarum/common/models/Post';
import User from 'flarum/common/models/User';

export default [
  new Extend.Model(Post) //
    .attribute<boolean>('isPinned')
    .attribute('pinnedAt', Model.transformDate)
    .hasOne<User>('pinnedBy'),

  new Extend.Model(Discussion) //
    .attribute<boolean>('canPinPosts')
    .hasMany<Post>('pinnedPosts'),
];
