import Component, { type ComponentAttrs } from 'flarum/common/Component';
import type Post from 'flarum/common/models/Post';
export interface PinnedLabelAttrs extends ComponentAttrs {
    post: Post;
}
export default class PinnedLabel extends Component<PinnedLabelAttrs> {
    view(): JSX.Element;
}
