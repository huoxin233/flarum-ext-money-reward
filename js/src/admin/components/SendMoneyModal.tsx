/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import type Mithril from 'mithril';
import app from 'flarum/admin/app';
import { IFormModalAttrs } from 'flarum/common/components/FormModal';
import FormModal from 'flarum/common/components/FormModal';
import Form from 'flarum/common/components/Form';
import Button from 'flarum/common/components/Button';
import Checkbox from 'flarum/common/components/Checkbox';
import Select from 'flarum/common/components/Select';
import Switch from 'flarum/common/components/Switch';
import Avatar from 'flarum/common/components/Avatar';
import GroupBadge from 'flarum/common/components/GroupBadge';
import Input from 'flarum/common/components/Input';
import GambitsAutocompleteDropdown from 'flarum/common/components/GambitsAutocompleteDropdown';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import extractText from 'flarum/common/utils/extractText';
import username from 'flarum/common/helpers/username';
import { GambitType } from 'flarum/common/query/IGambit';
import type IGambit from 'flarum/common/query/IGambit';
import type Group from 'flarum/common/models/Group';
import type User from 'flarum/common/models/User';

type TargetType = 'all' | 'groups' | 'users' | 'filter';

interface SendMoneyResponse {
  userMatchCount: number;
}

export default class SendMoneyModal extends FormModal<IFormModalAttrs> {
  amount: string = '';
  notify: boolean = false;
  message: string = '';
  suspended: boolean = false;
  lastActivity: string = '';
  targetType: TargetType = 'all';
  groupIds: number[] = [];
  selectedUsers: User[] = [];
  userQuery: string = '';
  userSearchResults: User[] = [];
  searchingUsers: boolean = false;
  searchTimer: number | null = null;
  filterQuery: string = '';
  filterTimer: number | null = null;
  previewCount: number | null = null;

  className() {
    return 'Modal--small';
  }

  title() {
    return app.translator.trans('huoxin-money-reward.lib.modal.title');
  }

  oncreate(vnode: Mithril.VnodeDOM<IFormModalAttrs, this>) {
    super.oncreate(vnode);

    this.refresh();
  }

  onremove(vnode: Mithril.VnodeDOM<IFormModalAttrs, this>) {
    super.onremove(vnode);

    if (this.searchTimer !== null) {
      window.clearTimeout(this.searchTimer);
      this.searchTimer = null;
    }

    if (this.filterTimer !== null) {
      window.clearTimeout(this.filterTimer);
      this.filterTimer = null;
    }
  }

  content() {
    const groups = app.store
      .all<Group>('groups')
      .filter((group) => String(group.id()) !== '2')
      .sort((a, b) => Number(a.id()) - Number(b.id()));

    const missingTargets =
      (this.targetType === 'groups' && this.groupIds.length === 0) ||
      (this.targetType === 'users' && this.selectedUsers.length === 0) ||
      (this.targetType === 'filter' && Object.keys(this.buildFilterParams()).length === 0);

    return (
      <div className="Modal-body">
        <Form>
          <div className="Form-group">
            <label>{app.translator.trans('huoxin-money-reward.lib.modal.amount')}</label>
            <input
              className="FormControl"
              type="number"
              value={this.amount}
              oninput={(event: Event) => {
                this.amount = (event.target as HTMLInputElement).value;
              }}
              min={0}
              step={0.1}
              disabled={this.loading}
            />
          </div>

          <div className="Form-group">
            <label>{app.translator.trans('huoxin-money-reward.lib.modal.targetType')}</label>
            <Select
              value={this.targetType}
              disabled={this.loading}
              options={{
                all: extractText(app.translator.trans('huoxin-money-reward.lib.modal.targetOptions.all')),
                groups: extractText(app.translator.trans('huoxin-money-reward.lib.modal.targetOptions.groups')),
                users: extractText(app.translator.trans('huoxin-money-reward.lib.modal.targetOptions.users')),
                filter: extractText(app.translator.trans('huoxin-money-reward.lib.modal.targetOptions.filter')),
              }}
              onchange={(value: TargetType) => {
                this.targetType = value;
                this.refresh();
              }}
            />
          </div>

          {this.targetType === 'groups' && (
            <div className="Form-group SendMoneyModal-groups">
              <label>{app.translator.trans('huoxin-money-reward.lib.modal.groups')}</label>
              {groups.map((group) => {
                const groupId = Number(group.id());
                const checked = this.groupIds.includes(groupId);

                return (
                  <Checkbox
                    state={checked}
                    disabled={this.loading}
                    onchange={(nextChecked: boolean) => {
                      this.groupIds = nextChecked ? Array.from(new Set([...this.groupIds, groupId])) : this.groupIds.filter((id) => id !== groupId);
                      this.refresh();
                    }}
                  >
                    <GroupBadge group={group} /> {group.namePlural()}
                  </Checkbox>
                );
              })}
              <div className="helpText">{app.translator.trans('huoxin-money-reward.lib.modal.groupsHelp')}</div>
            </div>
          )}

          {this.targetType === 'users' && (
            <div className="Form-group SendMoneyModal-users">
              <label>{app.translator.trans('huoxin-money-reward.lib.modal.users')}</label>
              <input
                className="FormControl"
                type="text"
                value={this.userQuery}
                disabled={this.loading}
                placeholder={extractText(app.translator.trans('huoxin-money-reward.lib.modal.usersPlaceholder'))}
                oninput={(event: Event) => {
                  this.onUserSearchInput((event.target as HTMLInputElement).value);
                }}
              />
              {this.searchingUsers && <LoadingIndicator display="inline" size="small" />}
              {this.userSearchResults.length > 0 ? (
                <ul className="SendMoneyModal-searchResults">
                  {this.userSearchResults.map((user) => {
                    const alreadyAdded = this.selectedUsers.some((selected) => selected.id() === user.id());

                    return (
                      <li>
                        <Button
                          type="button"
                          className="Button Button--block"
                          disabled={alreadyAdded || this.loading}
                          onclick={() => {
                            if (!alreadyAdded) {
                              this.selectedUsers = [...this.selectedUsers, user];
                              this.userQuery = '';
                              this.userSearchResults = [];
                              this.refresh();
                            }
                          }}
                        >
                          <Avatar user={user} /> {username(user)}
                        </Button>
                      </li>
                    );
                  })}
                </ul>
              ) : (
                this.userQuery.trim().length > 0 &&
                !this.searchingUsers && <div className="helpText">{app.translator.trans('huoxin-money-reward.lib.modal.usersEmpty')}</div>
              )}

              {this.selectedUsers.length > 0 ? (
                <div className="SendMoneyModal-userChips">
                  {this.selectedUsers.map((user) => (
                    <span className="SendMoneyModal-userChip">
                      <Avatar user={user} /> {username(user)}{' '}
                      <Button
                        type="button"
                        className="Button Button--icon Button--link"
                        icon="fas fa-times"
                        aria-label={extractText(app.translator.trans('huoxin-money-reward.lib.modal.removeUser'))}
                        disabled={this.loading}
                        onclick={() => {
                          this.selectedUsers = this.selectedUsers.filter((selected) => selected.id() !== user.id());
                          this.refresh();
                        }}
                      />
                    </span>
                  ))}
                </div>
              ) : (
                <div className="helpText">{app.translator.trans('huoxin-money-reward.lib.modal.noUsersSelected')}</div>
              )}
            </div>
          )}

          {this.targetType === 'filter' && this.renderFilterSection()}

          <div className="Form-group">
            <Switch
              state={this.notify}
              onchange={(value: boolean) => {
                this.notify = value;
              }}
              disabled={this.loading}
            >
              {app.translator.trans('huoxin-money-reward.lib.modal.notify')}
            </Switch>
          </div>

          <div className="Form-group">
            <label>{app.translator.trans('huoxin-money-reward.lib.modal.message')}</label>
            <textarea
              className="FormControl"
              disabled={!this.notify || this.loading}
              value={this.notify ? this.message : ''}
              oninput={(event: Event) => {
                this.message = (event.target as HTMLTextAreaElement).value;
              }}
              placeholder={this.notify ? '' : extractText(app.translator.trans('huoxin-money-reward.lib.modal.messagePlaceholder'))}
            />
            <div className="helpText">{app.translator.trans('huoxin-money-reward.lib.modal.messageHelp')}</div>
          </div>

          <div className="Form-group">
            <Switch
              state={this.suspended}
              onchange={(value: boolean) => {
                this.suspended = value;
                this.refresh();
              }}
              disabled={this.loading}
            >
              {app.translator.trans('huoxin-money-reward.lib.modal.suspended')}
            </Switch>
          </div>

          <div className="Form-group">
            <label>{app.translator.trans('huoxin-money-reward.lib.modal.lastActivity')}</label>
            <input
              className="FormControl"
              type="date"
              value={this.lastActivity}
              onchange={(event: Event) => {
                this.lastActivity = (event.target as HTMLInputElement).value;
                this.refresh();
              }}
              disabled={this.loading}
            />
          </div>

          <div className="Form-group">
            <p>
              {app.translator.trans('huoxin-money-reward.lib.modal.preview', {
                count: this.previewCount === null ? <LoadingIndicator display="inline" size="small" /> : this.previewCount,
              })}
            </p>
          </div>

          <div className="Form-group">
            <Button
              type="submit"
              className="Button Button--primary"
              loading={this.loading}
              disabled={parseFloat(this.amount || '0') <= 0 || missingTargets}
            >
              {app.translator.trans('huoxin-money-reward.lib.modal.submit')}
            </Button>
          </div>
        </Form>
      </div>
    );
  }

  renderFilterSection(): Mithril.Children {
    const gambits = app.search?.gambits?.for('users').filter((gambit) => gambit.enabled()) || [];

    const onFilterChange = (value: string) => {
      this.filterQuery = value;
      this.scheduleFilterRefresh();
    };

    return (
      <div className="Form-group SendMoneyModal-filter">
        <label>{app.translator.trans('huoxin-money-reward.lib.modal.filterQuery')}</label>
        <GambitsAutocompleteDropdown resource="users" query={this.filterQuery} onchange={onFilterChange}>
          <Input
            type="search"
            clearable={true}
            disabled={this.loading}
            placeholder={extractText(app.translator.trans('huoxin-money-reward.lib.modal.filterPlaceholder'))}
            value={this.filterQuery}
            onchange={onFilterChange}
          />
        </GambitsAutocompleteDropdown>

        {gambits.length > 0 && (
          <div className="SendMoneyModal-filters">
            {gambits.flatMap((gambit) => {
              if (gambit.type === GambitType.Grouped) {
                const { group, key } = (gambit as IGambit<GambitType.Grouped>).suggestion();

                return (Array.isArray(key) ? key : [key]).map((value) => this.renderFilterChip(`${group}:${value}`));
              }

              const { key, hint } = (gambit as IGambit<GambitType.KeyValue>).suggestion();

              return this.renderFilterChip(`${key}:`, hint);
            })}
          </div>
        )}
        <div className="helpText">{app.translator.trans('huoxin-money-reward.lib.modal.filterHelp')}</div>
      </div>
    );
  }

  renderFilterChip(filter: string, hint?: string): Mithril.Children {
    return (
      <Button type="button" className="Button SendMoneyModal-filterChip" disabled={this.loading} onclick={() => this.addFilterToken(filter)}>
        <code>{filter}</code>
        {!!hint && <span className="SendMoneyModal-filterHint">{hint}</span>}
      </Button>
    );
  }

  addFilterToken(token: string) {
    this.filterQuery = this.filterQuery.trim() ? `${this.filterQuery.trim()} ${token}` : token;

    if (token.endsWith(':')) {
      const input = this.element?.querySelector<HTMLInputElement>('.SendMoneyModal-filter input[type=search]');
      input?.focus();
      input?.setSelectionRange(this.filterQuery.length, this.filterQuery.length);
    } else {
      this.refresh();
    }
  }

  scheduleFilterRefresh() {
    if (this.filterTimer !== null) {
      window.clearTimeout(this.filterTimer);
      this.filterTimer = null;
    }

    this.filterTimer = window.setTimeout(() => {
      this.refresh();
    }, 250);
  }

  buildFilterParams(): Record<string, unknown> {
    const trimmed = this.filterQuery.trim();
    if (!trimmed) {
      return {};
    }

    const applied = app.search?.gambits?.apply('users', { q: trimmed }) || { q: trimmed };
    const result: Record<string, unknown> = {};

    Object.entries(applied).forEach(([key, value]) => {
      if (value !== undefined && value !== null && value !== '') {
        result[key] = value;
      }
    });

    return result;
  }

  onUserSearchInput(value: string) {
    this.userQuery = value;

    if (this.searchTimer !== null) {
      window.clearTimeout(this.searchTimer);
      this.searchTimer = null;
    }

    const query = value.trim();

    if (!query) {
      this.userSearchResults = [];
      this.searchingUsers = false;
      return;
    }

    this.searchingUsers = true;
    this.searchTimer = window.setTimeout(() => {
      app.store
        .find<User[]>('users', { filter: { q: query } })
        .then((users) => {
          this.userSearchResults = users;
          this.searchingUsers = false;
          m.redraw();
        })
        .catch(() => {
          this.searchingUsers = false;
          m.redraw();
        });
    }, 250);
  }

  refresh() {
    this.previewCount = null;

    this.request(true)
      .then((response) => {
        this.previewCount = response.userMatchCount;
        m.redraw();
      })
      .catch(() => {
        this.previewCount = 0;
        m.redraw();
      });
  }

  request(dryRun: boolean = false): Promise<SendMoneyResponse> {
    const filter = this.targetType === 'filter' ? this.buildFilterParams() : {};

    return app.request<SendMoneyResponse>({
      method: 'POST',
      url: app.forum.attribute('apiUrl') + '/money-reward/send-to-all',
      extract: false,
      errorHandler: this.onerror.bind(this),
      body: {
        targetType: this.targetType,
        groupIds: this.targetType === 'groups' ? this.groupIds : [],
        userIds: this.targetType === 'users' ? this.selectedUsers.map((user) => Number(user.id())) : [],
        filter,
        filterQuery: this.targetType === 'filter' ? this.filterQuery.trim() : '',
        suspended: this.suspended,
        lastActivity: this.lastActivity,
        amount: this.amount,
        notify: this.notify,
        message: this.message,
        dryRun,
      },
    });
  }

  onsubmit(event: Event) {
    event.preventDefault();

    this.loading = true;

    this.request()
      .then((response) => {
        this.hide();

        app.alerts.show(
          { type: 'success' },
          app.translator.trans('huoxin-money-reward.lib.modal.success', {
            count: response.userMatchCount,
          })
        );
      })
      .catch(() => {
        this.loading = false;
        m.redraw();
      });
  }
}
