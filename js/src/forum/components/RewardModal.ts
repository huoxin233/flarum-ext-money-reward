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
import Button from 'flarum/common/components/Button';
import Switch from 'flarum/common/components/Switch';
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

    return m('.Modal-body', [
      m('.Form-group', [
        app.translator.trans('huoxin-money-reward.forum.modal.target', {
          number: this.attrs.post.number(),
          user: this.attrs.post.user(),
        }),
      ]),
      preselection.length > 0
        ? m('.Form-group', [
            preselection.map((amount, index) => {
              return m('label', [
                m('input', {
                  type: 'radio',
                  name: 'money-reward-preselection',
                  checked: this.preselectAmount === index && !this.customAmount,
                  onchange: () => {
                    this.preselectAmount = index;
                    this.customAmount = false;
                  },
                }),
                ' ',
                FormattedMoney.component({
                  money: amount,
                }),
              ]);
            }),
            app.forum.attribute('huoxinMoneyRewardCustomAmounts')
              ? m('label', [
                  m('input', {
                    type: 'radio',
                    name: 'money-reward-preselection',
                    checked: this.customAmount,
                    onchange: () => {
                      this.customAmount = true;
                    },
                  }),
                  ' ',
                  app.translator.trans('huoxin-money-reward.forum.modal.optionCustom'),
                ])
              : null,
          ])
        : null,
      this.customAmount
        ? m('.Form-group', [
            m('label', app.translator.trans('huoxin-money-reward.forum.modal.label.custom')),
            m('input.FormControl', {
              type: 'number',
              value: this.customAmountValue,
              oninput: (event: Event) => {
                this.customAmountValue = (event.target as HTMLInputElement).value;
              },
              min: app.forum.attribute('huoxinMoneyRewardCustomAmountsMin'),
              max: app.forum.attribute('huoxinMoneyRewardCustomAmountsMax') || undefined,
              step: 1 / Math.pow(10, app.forum.attribute<number>('huoxinMoneyRewardCustomAmountsDecimals') || 0),
            }),
          ])
        : '',
      m('.Form-group', [
        app.translator.trans('huoxin-money-reward.forum.modal.balance', {
          amount: FormattedMoney.component({
            money: app.session.user!.attribute<number>('money') ?? 0,
          }),
        }),
      ]),
      canCreateMoney
        ? m('.Form-group', [
            Switch.component(
              {
                state: this.createMoney,
                onchange: (value: boolean) => {
                  this.createMoney = value;
                },
              },
              app.translator.trans('huoxin-money-reward.forum.modal.label.create')
            ),
          ])
        : null,
      m('.Form-group', [
        m('label', app.translator.trans('huoxin-money-reward.forum.modal.label.comment')),
        m('textarea.FormControl', {
          value: this.comment,
          oninput: (event: Event) => {
            this.comment = (event.target as HTMLTextAreaElement).value;
          },
        }),
      ]),
      m(
        '.Form-group',
        Button.component(
          {
            type: 'submit',
            className: 'Button Button--primary',
            loading: this.loading,
            disabled: (this.customAmount && parseFloat(this.customAmountValue || '0') <= 0) || (!this.customAmount && preselection.length === 0),
          },
          app.translator.trans('huoxin-money-reward.forum.modal.submit')
        )
      ),
    ]);
  }

  onsubmit(event: Event) {
    event.preventDefault();

    if (!this.loading) {
      this.loading = true;

      app
        .request<ApiPayloadSingle>({
          method: 'POST',
          url: app.forum.attribute('apiUrl') + '/posts/' + this.attrs.post.id() + '/money-reward',
          errorHandler: this.onerror.bind(this),
          body: {
            data: {
              attributes: {
                amount: this.customAmount
                  ? this.customAmountValue
                  : app.forum.attribute<string[]>('huoxinMoneyRewardPreselection')[this.preselectAmount],
                createMoney: !!app.forum.attribute('huoxinMoneyRewardCreateMoney') && this.createMoney,
                comment: this.comment,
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
