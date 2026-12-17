import 'flarum/common/models/Discussion';
import 'flarum/common/models/Post';

import type Post from 'flarum/common/models/Post';
import type User from 'flarum/common/models/User';

declare module 'flarum/common/models/Discussion' {
  export default interface Discussion {
    canPinPosts(): boolean;
    pinnedPosts(): (Post | undefined)[] | false;
  }
}

declare module 'flarum/common/models/Post' {
  export default interface Post {
    isPinned(): boolean | undefined;
    pinnedAt(): Date | null | undefined;
    /** Undefined when the pinner is linked but wasn't loaded. */
    pinnedBy(): User | false | undefined;
  }
}
