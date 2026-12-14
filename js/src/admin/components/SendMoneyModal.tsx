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
import Switch from 'flarum/common/components/Switch';
import Avatar from 'flarum/common/components/Avatar';
import GroupBadge from 'flarum/common/components/GroupBadge';
import Pill from 'flarum/common/components/Pill';
import Input from 'flarum/common/components/Input';
import GambitsAutocompleteDropdown from 'flarum/common/components/GambitsAutocompleteDropdown';
import UserSearchResult from 'flarum/common/components/UserSearchResult';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import extractText from 'flarum/common/utils/extractText';
import classList from 'flarum/common/utils/classList';
import username from 'flarum/common/helpers/username';
import { GambitType } from 'flarum/common/query/IGambit';
import type IGambit from 'flarum/common/query/IGambit';
import type Group from 'flarum/common/models/Group';
import type User from 'flarum/common/models/User';

type TargetType = 'recipients' | 'filter';

interface SendMoneyResponse {
  userMatchCount: number;
}

export default class SendMoneyModal extends FormModal<IFormModalAttrs> {
  amount: string = '';
  notify: boolean = false;
  message: string = '';
  suspended: boolean = false;
  lastActivity: string = '';
  targetType: TargetType = 'recipients';
  groupIds: number[] = [];
  selectedUsers: User[] = [];
  recipientQuery: string = '';
  recipientDropdownOpen: boolean = false;
  userSearchResults: User[] = [];
  searchingUsers: boolean = false;
  searchTimer: number | null = null;
  filterQuery: string = '';
  filterTimer: number | null = null;
  previewCount: number | null = null;

  oninit(vnode: Mithril.Vnode<IFormModalAttrs, this>) {
    super.oninit(vnode);

    // Default to the Member group (ID 3) so opening the modal immediately targets all registered users.
    const memberGroup = app.store.getById<Group>('groups', '3');
    if (memberGroup) {
      this.groupIds = [3];
    }
  }

  className() {
    return 'SendMoneyModal';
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
    const missingTargets =
      (this.targetType === 'recipients' && this.groupIds.length === 0 && this.selectedUsers.length === 0) ||
      (this.targetType === 'filter' && Object.keys(this.buildFilterParams()).length === 0);

    return (
      <div className="Modal-body">
        <Form>
          <div className="Form-group SendMoneyModal-recipientsGroup">
            <div className="SendMoneyModal-fieldHeader">
              <label>{app.translator.trans('huoxin-money-reward.lib.modal.recipients')}</label>
              <Button
                type="button"
                className="Button Button--link SendMoneyModal-modeToggle"
                disabled={this.loading}
                onclick={() => {
                  this.targetType = this.targetType === 'recipients' ? 'filter' : 'recipients';
                  this.recipientDropdownOpen = false;
                  this.refresh();
                }}
              >
                {app.translator.trans(
                  this.targetType === 'recipients' ? 'huoxin-money-reward.lib.modal.useFilter' : 'huoxin-money-reward.lib.modal.useRecipients'
                )}
              </Button>
            </div>

            {this.targetType === 'recipients' ? this.renderRecipientsPicker() : this.renderFilterSection()}
          </div>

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

  availableGroups(): Group[] {
    const query = this.recipientQuery.trim().toLocaleLowerCase();

    return app.store
      .all<Group>('groups')
      .filter((group) => String(group.id()) !== '2')
      .filter((group) => !this.groupIds.includes(Number(group.id())))
      .filter((group) => !query || group.namePlural().toLocaleLowerCase().includes(query) || group.nameSingular().toLocaleLowerCase().includes(query))
      .sort((a, b) => Number(a.id()) - Number(b.id()));
  }

  availableUsers(): User[] {
    return this.userSearchResults.filter((user) => !this.selectedUsers.some((selected) => selected.id() === user.id()));
  }

  renderRecipientsPicker(): Mithril.Children {
    const selectedGroups = this.groupIds.map((id) => app.store.getById<Group>('groups', String(id))).filter((group): group is Group => !!group);
    const matchingGroups = this.availableGroups();
    const matchingUsers = this.availableUsers();
    const hasQuery = this.recipientQuery.trim().length > 0;
    const showDropdown = this.recipientDropdownOpen && (matchingGroups.length > 0 || matchingUsers.length > 0 || this.searchingUsers || hasQuery);

    return (
      <div className={classList('Dropdown SendMoneyModal-recipientPicker', { open: showDropdown })}>
        <div
          className={classList('FormControl SendMoneyModal-recipientBox', { focused: this.recipientDropdownOpen })}
          onclick={() => {
            this.element?.querySelector<HTMLInputElement>('.SendMoneyModal-recipientInput')?.focus();
          }}
        >
          {selectedGroups.map((group) => (
            <Pill
              deletable={!this.loading}
              className="Pill-alt"
              ondelete={() => {
                this.groupIds = this.groupIds.filter((id) => id !== Number(group.id()));
                this.refresh();
              }}
            >
              <GroupBadge group={group} />
              <span>{group.namePlural()}</span>
            </Pill>
          ))}
          {this.selectedUsers.map((user) => (
            <Pill
              deletable={!this.loading}
              className="Pill-alt"
              ondelete={() => {
                this.selectedUsers = this.selectedUsers.filter((selected) => selected.id() !== user.id());
                this.refresh();
              }}
            >
              <Avatar user={user} />
              <span>{username(user)}</span>
            </Pill>
          ))}
          <input
            type="text"
            className="SendMoneyModal-recipientInput"
            value={this.recipientQuery}
            disabled={this.loading}
            placeholder={
              selectedGroups.length === 0 && this.selectedUsers.length === 0
                ? extractText(app.translator.trans('huoxin-money-reward.lib.modal.recipientsPlaceholder'))
                : ''
            }
            onfocus={() => {
              this.recipientDropdownOpen = true;
            }}
            onblur={() => {
              this.recipientDropdownOpen = false;
            }}
            oninput={(event: Event) => {
              this.onRecipientSearchInput((event.target as HTMLInputElement).value);
            }}
            onkeydown={(event: KeyboardEvent) => {
              if (event.key === 'Backspace' && !this.recipientQuery && !this.loading) {
                if (this.selectedUsers.length > 0) {
                  this.selectedUsers = this.selectedUsers.slice(0, -1);
                  this.refresh();
                } else if (this.groupIds.length > 0) {
                  this.groupIds = this.groupIds.slice(0, -1);
                  this.refresh();
                }
              }
            }}
          />
        </div>

        {showDropdown && (
          <ul
            className="Dropdown-menu SendMoneyModal-recipientMenu"
            onmousedown={(event: MouseEvent) => {
              event.preventDefault();
            }}
          >
            {matchingGroups.length > 0 && (
              <>
                <li className="dropdown-header">{app.translator.trans('huoxin-money-reward.lib.modal.groups')}</li>
                {matchingGroups.map((group) => (
                  <li className="SendMoneyModal-groupOption">
                    <button
                      type="button"
                      disabled={this.loading}
                      onclick={() => {
                        this.groupIds = Array.from(new Set([...this.groupIds, Number(group.id())]));
                        this.recipientQuery = '';
                        this.refresh();
                      }}
                    >
                      <GroupBadge group={group} />
                      <span>{group.namePlural()}</span>
                    </button>
                  </li>
                ))}
              </>
            )}

            {(matchingUsers.length > 0 || this.searchingUsers || (hasQuery && matchingGroups.length === 0)) && (
              <>
                {matchingGroups.length > 0 && <li className="Dropdown-separator" />}
                <li className="dropdown-header">{app.translator.trans('huoxin-money-reward.lib.modal.users')}</li>
                {this.searchingUsers ? (
                  <li className="SendMoneyModal-searchLoading">
                    <LoadingIndicator display="inline" size="small" />
                  </li>
                ) : matchingUsers.length > 0 ? (
                  matchingUsers.map((user) => (
                    <UserSearchResult
                      user={user}
                      query={this.recipientQuery}
                      disabled={this.loading}
                      onclick={() => {
                        if (!this.selectedUsers.some((selected) => selected.id() === user.id())) {
                          this.selectedUsers = [...this.selectedUsers, user];
                        }
                        this.recipientQuery = '';
                        this.userSearchResults = [];
                        this.refresh();
                      }}
                    />
                  ))
                ) : (
                  <li className="SendMoneyModal-searchEmpty helpText">{app.translator.trans('huoxin-money-reward.lib.modal.usersEmpty')}</li>
                )}
              </>
            )}
          </ul>
        )}

        {selectedGroups.length === 0 && this.selectedUsers.length === 0 && (
          <div className="helpText">{app.translator.trans('huoxin-money-reward.lib.modal.noRecipients')}</div>
        )}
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
      <div className="SendMoneyModal-filter">
        <GambitsAutocompleteDropdown resource="users" query={this.filterQuery} onchange={onFilterChange}>
          <Input
            type="search"
            prefixIcon="fas fa-filter"
            clearable={true}
            disabled={this.loading}
            placeholder={extractText(app.translator.trans('huoxin-money-reward.lib.modal.filterPlaceholder'))}
            value={this.filterQuery}
            onchange={onFilterChange}
          />
        </GambitsAutocompleteDropdown>

        {gambits.length > 0 && (
          <div className="SendMoneyModal-filters">
            <span className="SendMoneyModal-filters-label">{app.translator.trans('huoxin-money-reward.lib.modal.filterBy')}</span>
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
      <Button
        type="button"
        className="Button UserListPage-filter SendMoneyModal-filterChip"
        disabled={this.loading}
        onclick={() => this.addFilterToken(filter)}
      >
        <code>{filter}</code>
        {!!hint && <span className="UserListPage-filter-hint SendMoneyModal-filterHint">{hint}</span>}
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

  onRecipientSearchInput(value: string) {
    this.recipientQuery = value;
    this.recipientDropdownOpen = true;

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

  send(dryRun: boolean) {
    return app.request<SendMoneyResponse>({
      method: 'POST',
      url: app.forum.attribute('apiUrl') + '/money-reward/send-to-all',
      errorHandler: this.onerror.bind(this),
      body: {
        amount: this.amount,
        notify: this.notify,
        message: this.message,
        suspended: this.suspended,
        lastActivity: this.lastActivity,
        targetType: this.targetType,
        groupIds: this.targetType === 'recipients' ? this.groupIds : [],
        userIds: this.targetType === 'recipients' ? this.selectedUsers.map((user) => Number(user.id())) : [],
        filter: this.targetType === 'filter' ? this.buildFilterParams() : {},
        filterQuery: this.targetType === 'filter' ? this.filterQuery.trim() : '',
        dryRun,
      },
    });
  }

  refresh() {
    this.previewCount = null;
    m.redraw();

    this.send(true)
      .then((response) => {
        this.previewCount = response.userMatchCount;
        m.redraw();
      })
      .catch(() => {
        this.previewCount = 0;
        m.redraw();
      });
  }

  onsubmit(event: Event) {
    event.preventDefault();

    if (!this.loading) {
      this.loading = true;

      this.send(false).then(
        (response) => {
          this.loading = false;
          app.alerts.show(
            { type: 'success' },
            app.translator.trans('huoxin-money-reward.lib.modal.success', {
              count: response.userMatchCount,
            })
          );
          this.hide();
        },
        () => {
          this.loading = false;
          m.redraw();
        }
      );
    }
  }
}
