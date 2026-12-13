import type Mithril from 'mithril';
import Modal, { IInternalModalAttrs } from 'flarum/common/components/Modal';
interface SendMoneyResponse {
    userMatchCount: number;
}
export default class SendMoneyModal extends Modal<IInternalModalAttrs> {
    amount: string;
    notify: boolean;
    message: string;
    suspended: boolean;
    lastActivity: string;
    previewCount: number | null;
    className(): string;
    title(): import("@askvortsov/rich-icu-message-formatter").NestedStringArray;
    oncreate(vnode: Mithril.VnodeDOM<IInternalModalAttrs, this>): void;
    content(): any;
    refresh(): void;
    request(dryRun?: boolean): Promise<SendMoneyResponse>;
    onsubmit(event: Event): void;
}
export {};
