import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Post from 'flarum/common/models/Post';
export interface PinnedPostPreviewAttrs extends ComponentAttrs {
    post: Post;
}
export default class PinnedPostPreview extends Component<PinnedPostPreviewAttrs> {
    view(): JSX.Element;
}
