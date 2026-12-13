import type Mithril from 'mithril';
import UserPage from 'flarum/forum/components/UserPage';
import { ComponentAttrs } from 'flarum/common/Component';
import User from 'flarum/common/models/User';
import Reward from '../models/Reward';
export default class RewardHistoryPage extends UserPage {
    loading: boolean;
    loadingMore: boolean;
    moreResults: boolean;
    rewards: Reward[];
    oninit(vnode: Mithril.Vnode<ComponentAttrs, this>): void;
    show(user: User): void;
    loadRewards(offset?: number): void;
    content(): JSX.Element;
}
