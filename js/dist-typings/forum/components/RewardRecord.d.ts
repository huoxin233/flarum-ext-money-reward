import Component, { ComponentAttrs } from 'flarum/common/Component';
import Reward from '../models/Reward';
interface RewardRecordAttrs extends ComponentAttrs {
    reward: Reward;
    showReceiver?: boolean;
}
export default class RewardRecord extends Component<RewardRecordAttrs> {
    view(): JSX.Element;
}
export {};
