import type Mithril from 'mithril';
import { IFormModalAttrs } from 'flarum/common/components/FormModal';
import FormModal from 'flarum/common/components/FormModal';
import type Group from 'flarum/common/models/Group';
import type User from 'flarum/common/models/User';
type TargetType = 'recipients' | 'filter';
interface SendMoneyResponse {
    userMatchCount: number;
}
export default class SendMoneyModal extends FormModal<IFormModalAttrs> {
    amount: string;
    notify: boolean;
    message: string;
    suspended: boolean;
    lastActivity: string;
    targetType: TargetType;
    groupIds: number[];
    selectedUsers: User[];
    recipientQuery: string;
    recipientDropdownOpen: boolean;
    userSearchResults: User[];
    searchingUsers: boolean;
    searchTimer: number | null;
    filterQuery: string;
    filterTimer: number | null;
    previewCount: number | null;
    oninit(vnode: Mithril.Vnode<IFormModalAttrs, this>): void;
    className(): string;
    title(): string | any[];
    oncreate(vnode: Mithril.VnodeDOM<IFormModalAttrs, this>): void;
    onremove(vnode: Mithril.VnodeDOM<IFormModalAttrs, this>): void;
    content(): JSX.Element;
    availableGroups(): Group[];
    availableUsers(): User[];
    renderGroupIcon(group: Group): Mithril.Children;
    renderRecipientsPicker(): Mithril.Children;
    renderFilterSection(): Mithril.Children;
    scheduleFilterRefresh(): void;
    buildFilterParams(): Record<string, unknown>;
    onRecipientSearchInput(value: string): void;
    send(dryRun: boolean): Promise<SendMoneyResponse>;
    refresh(): void;
    onsubmit(event: Event): void;
}
export {};
