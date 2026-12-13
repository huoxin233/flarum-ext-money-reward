import type Mithril from 'mithril';
import { IFormModalAttrs } from 'flarum/common/components/FormModal';
import FormModal from 'flarum/common/components/FormModal';
import Post from 'flarum/common/models/Post';
interface RewardModalAttrs extends IFormModalAttrs {
    post: Post;
}
export default class RewardModal extends FormModal<RewardModalAttrs> {
    preselectAmount: number;
    customAmount: boolean;
    customAmountValue: string;
    createMoney: boolean;
    comment: string;
    loading: boolean;
    oninit(vnode: Mithril.Vnode<RewardModalAttrs, this>): void;
    className(): string;
    title(): string | any[];
    content(): JSX.Element;
    onsubmit(event: Event): void;
}
export {};
