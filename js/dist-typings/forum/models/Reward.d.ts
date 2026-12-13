import Model from 'flarum/common/Model';
import Post from 'flarum/common/models/Post';
import User from 'flarum/common/models/User';
export default class Reward extends Model {
    amount: () => number;
    newMoney: () => boolean;
    comment: () => string | null;
    postRedacted: () => boolean;
    createdAt: () => Date | null | undefined;
    post: () => false | Post;
    giver: () => false | User;
    receiver: () => false | User;
}
