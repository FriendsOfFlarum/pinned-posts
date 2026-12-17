import type Discussion from 'flarum/common/models/Discussion';
import type Post from 'flarum/common/models/Post';
export declare function visiblePinnedPosts(discussion: Discussion): Post[];
export declare function isFirstPost(post: Post): boolean;
export declare function canTogglePin(post: Post): boolean;
export declare function syncPinnedRelationship(discussion: Discussion, post: Post): void;
