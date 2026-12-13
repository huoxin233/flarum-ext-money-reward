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
import app from 'flarum/forum/app';
import { IFormModalAttrs } from 'flarum/common/components/FormModal';
import FormModal from 'flarum/common/components/FormModal';
import Form from 'flarum/common/components/Form';
import Button from 'flarum/common/components/Button';
import Switch from 'flarum/common/components/Switch';
import username from 'flarum/common/helpers/username';
import { ApiPayloadSingle } from 'flarum/common/Store';
import Post from 'flarum/common/models/Post';
import FormattedMoney from './FormattedMoney';

interface RewardModalAttrs extends IFormModalAttrs {
  post: Post;
}

export default class RewardModal extends FormModal<RewardModalAttrs> {
  preselectAmount: number = 0;
  customAmount: boolean = false;
  customAmountValue: string = '';
  createMoney: boolean = false;
  comment: string = '';
  loading: boolean = false;

  oninit(vnode: Mithril.Vnode<RewardModalAttrs, this>) {
    super.oninit(vnode);

    this.createMoney = !!(app.forum.attribute('huoxinMoneyRewardCreateMoney') && app.forum.attribute('huoxinMoneyRewardCreateMoneyByDefault'));

    if ((app.forum.attribute<string[]>('huoxinMoneyRewardPreselection') || []).length === 0) {
      this.customAmount = true;
    }
  }

  className() {
    return 'Modal--small';
  }

  title() {
    return app.translator.trans('huoxin-money-reward.forum.modal.title');
  }

  content() {
    const preselection = app.forum.attribute<string[]>('huoxinMoneyRewardPreselection') || [];
    const canCreateMoney = !!app.forum.attribute('huoxinMoneyRewardCreateMoney');
    const postUser = this.attrs.post.user() || null;

    return (
      <div className="Modal-body">
        <Form>
          <div className="Form-group">
            {app.translator.trans('huoxin-money-reward.forum.modal.target', {
              number: this.attrs.post.number(),
              username: username(postUser),
              user: postUser,
            })}
          </div>

          {preselection.length > 0 && (
            <div className="Form-group">
              <div className="MoneyRewardModal-presets">
                {preselection.map((amount, index) => {
                  const selected = this.preselectAmount === index && !this.customAmount;

                  return (
                    <Button
                      type="button"
                      className={selected ? 'Button Button--primary' : 'Button'}
                      disabled={this.loading}
                      onclick={() => {
                        this.preselectAmount = index;
                        this.customAmount = false;
                      }}
                    >
                      <FormattedMoney money={amount} />
                    </Button>
                  );
                })}
                {app.forum.attribute('huoxinMoneyRewardCustomAmounts') && (
                  <Button
                    type="button"
                    className={this.customAmount ? 'Button Button--primary' : 'Button'}
                    disabled={this.loading}
                    onclick={() => {
                      this.customAmount = true;
                    }}
                  >
                    {app.translator.trans('huoxin-money-reward.forum.modal.optionCustom')}
                  </Button>
                )}
              </div>
            </div>
          )}

          {this.customAmount && (
            <div className="Form-group">
              <label>{app.translator.trans('huoxin-money-reward.forum.modal.label.custom')}</label>
              <input
                className="FormControl"
                type="number"
                value={this.customAmountValue}
                disabled={this.loading}
                oninput={(event: Event) => {
                  this.customAmountValue = (event.target as HTMLInputElement).value;
                }}
                min={app.forum.attribute('huoxinMoneyRewardCustomAmountsMin')}
                max={app.forum.attribute('huoxinMoneyRewardCustomAmountsMax') || undefined}
                step={1 / Math.pow(10, app.forum.attribute<number>('huoxinMoneyRewardCustomAmountsDecimals') || 0)}
              />
            </div>
          )}

          <div className="Form-group">
            {app.translator.trans('huoxin-money-reward.forum.modal.balance', {
              amount: <FormattedMoney money={app.session.user!.attribute<number>('money') ?? 0} />,
            })}
          </div>

          {canCreateMoney && (
            <div className="Form-group">
              <Switch
                state={this.createMoney}
                disabled={this.loading}
                onchange={(value: boolean) => {
                  this.createMoney = value;
                }}
              >
                {app.translator.trans('huoxin-money-reward.forum.modal.label.create')}
              </Switch>
            </div>
          )}

          <div className="Form-group">
            <label>{app.translator.trans('huoxin-money-reward.forum.modal.label.comment')}</label>
            <textarea
              className="FormControl"
              value={this.comment}
              disabled={this.loading}
              oninput={(event: Event) => {
                this.comment = (event.target as HTMLTextAreaElement).value;
              }}
            />
          </div>

          <div className="Form-group">
            <Button
              type="submit"
              className="Button Button--primary"
              loading={this.loading}
              disabled={(this.customAmount && parseFloat(this.customAmountValue || '0') <= 0) || (!this.customAmount && preselection.length === 0)}
            >
              {app.translator.trans('huoxin-money-reward.forum.modal.submit')}
            </Button>
          </div>
        </Form>
      </div>
    );
  }

  onsubmit(event: Event) {
    event.preventDefault();

    if (!this.loading) {
      this.loading = true;

      const rawAmount = this.customAmount
        ? this.customAmountValue
        : app.forum.attribute<string[]>('huoxinMoneyRewardPreselection')[this.preselectAmount];

      app
        .request<ApiPayloadSingle>({
          method: 'POST',
          url: app.forum.attribute('apiUrl') + '/money-reward',
          errorHandler: this.onerror.bind(this),
          body: {
            data: {
              type: 'money-reward',
              attributes: {
                amount: parseFloat(String(rawAmount || '0')),
                createMoney: !!app.forum.attribute('huoxinMoneyRewardCreateMoney') && this.createMoney,
                comment: this.comment || null,
              },
              relationships: {
                post: {
                  data: {
                    type: 'posts',
                    id: this.attrs.post.id(),
                  },
                },
              },
            },
          },
        })
        .then((payload) => {
          app.store.pushPayload(payload);

          this.hide();

          app.alerts.show({ type: 'success' }, app.translator.trans('huoxin-money-reward.forum.modal.success'));
        })
        .catch(() => {
          this.loading = false;
          m.redraw();
        });
    }
  }
}
