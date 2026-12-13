import type Mithril from 'mithril';
import Modal, { IInternalModalAttrs } from 'flarum/common/components/Modal';
import Post from 'flarum/common/models/Post';
interface RewardModalAttrs extends IInternalModalAttrs {
    post: Post;
}
export default class RewardModal extends Modal<RewardModalAttrs> {
    preselectAmount: number;
    customAmount: boolean;
    customAmountValue: string;
    createMoney: boolean;
    comment: string;
    loading: boolean;
    oninit(vnode: Mithril.Vnode<RewardModalAttrs, this>): void;
    className(): string;
    title(): import("@askvortsov/rich-icu-message-formatter").NestedStringArray;
    content(): any;
    onsubmit(event: Event): void;
}
export {};
