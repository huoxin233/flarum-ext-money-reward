import Component, { ComponentAttrs } from 'flarum/common/Component';
import Post from 'flarum/common/models/Post';
interface PostRewardsAttrs extends ComponentAttrs {
    post: Post;
}
export default class PostRewards extends Component<PostRewardsAttrs> {
    view(): JSX.Element | null;
}
export {};
