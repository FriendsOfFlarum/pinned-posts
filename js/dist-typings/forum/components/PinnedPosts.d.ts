import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Discussion from 'flarum/common/models/Discussion';
export interface PinnedPostsAttrs extends ComponentAttrs {
    discussion: Discussion;
}
export default class PinnedPosts extends Component<PinnedPostsAttrs> {
    static collapsedCount: number;
    expanded: boolean;
    view(): JSX.Element;
}
