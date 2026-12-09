import app from 'flarum/forum/app';
import RealtimeExtend from 'ext:flarum/realtime/forum/extenders/Realtime';

export default function extendRealtime() {
  new RealtimeExtend().onDiscussionStreamEvent('pinnedPostsMutation').extend(app, { name: 'fof-pinned-posts', exports: {} });
}
