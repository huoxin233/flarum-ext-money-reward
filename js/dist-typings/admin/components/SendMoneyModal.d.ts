import type Mithril from 'mithril';
import { IFormModalAttrs } from 'flarum/common/components/FormModal';
import FormModal from 'flarum/common/components/FormModal';
import type User from 'flarum/common/models/User';
type TargetType = 'all' | 'groups' | 'users' | 'filter';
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
    userQuery: string;
    userSearchResults: User[];
    searchingUsers: boolean;
    searchTimer: number | null;
    filterQuery: string;
    filterTimer: number | null;
    previewCount: number | null;
    className(): string;
    title(): string | any[];
    oncreate(vnode: Mithril.VnodeDOM<IFormModalAttrs, this>): void;
    onremove(vnode: Mithril.VnodeDOM<IFormModalAttrs, this>): void;
    content(): JSX.Element;
    renderFilterSection(): Mithril.Children;
    renderFilterChip(filter: string, hint?: string): Mithril.Children;
    addFilterToken(token: string): void;
    scheduleFilterRefresh(): void;
    buildFilterParams(): Record<string, unknown>;
    onUserSearchInput(value: string): void;
    refresh(): void;
    request(dryRun?: boolean): Promise<SendMoneyResponse>;
    onsubmit(event: Event): void;
}
export {};
