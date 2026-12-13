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
import Button from 'flarum/common/components/Button';
import Switch from 'flarum/common/components/Switch';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import extractText from 'flarum/common/utils/extractText';

interface SendMoneyResponse {
  userMatchCount: number;
}

export default class SendMoneyModal extends FormModal<IFormModalAttrs> {
  amount: string = '';
  notify: boolean = false;
  message: string = '';
  suspended: boolean = false;
  lastActivity: string = '';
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

  content() {
    return m('.Modal-body', [
      m('.Form-group', [
        m('label', app.translator.trans('huoxin-money-reward.lib.modal.amount')),
        m('input.FormControl', {
          type: 'number',
          value: this.amount,
          oninput: (event: Event) => {
            this.amount = (event.target as HTMLInputElement).value;
          },
          min: 0,
          step: 0.1,
          disabled: this.loading,
        }),
      ]),
      m('.Form-group', [
        Switch.component(
          {
            state: this.notify,
            onchange: (value: boolean) => {
              this.notify = value;
            },
            disabled: this.loading,
          },
          app.translator.trans('huoxin-money-reward.lib.modal.notify')
        ),
      ]),
      m('.Form-group', [
        m('label', app.translator.trans('huoxin-money-reward.lib.modal.message')),
        m('textarea.FormControl', {
          disabled: !this.notify || this.loading,
          value: this.notify ? this.message : '',
          oninput: (event: Event) => {
            this.message = (event.target as HTMLTextAreaElement).value;
          },
          placeholder: this.notify ? '' : extractText(app.translator.trans('huoxin-money-reward.lib.modal.messagePlaceholder')),
        }),
        m('.helpText', app.translator.trans('huoxin-money-reward.lib.modal.messageHelp')),
      ]),
      m('.Form-group', [
        Switch.component(
          {
            state: this.suspended,
            onchange: (value: boolean) => {
              this.suspended = value;
              this.refresh();
            },
            disabled: this.loading,
          },
          app.translator.trans('huoxin-money-reward.lib.modal.suspended')
        ),
      ]),
      m('.Form-group', [
        m('label', app.translator.trans('huoxin-money-reward.lib.modal.lastActivity')),
        m('input.FormControl', {
          type: 'date',
          value: this.lastActivity,
          onchange: (event: Event) => {
            this.lastActivity = (event.target as HTMLInputElement).value;
            this.refresh();
          },
          disabled: this.loading,
        }),
      ]),
      m('.Form-group', [
        m(
          'p',
          app.translator.trans('huoxin-money-reward.lib.modal.preview', {
            count: this.previewCount === null ? LoadingIndicator.component({ display: 'inline', size: 'small' }) : this.previewCount,
          })
        ),
      ]),
      m(
        '.Form-group',
        Button.component(
          {
            type: 'submit',
            className: 'Button Button--primary',
            loading: this.loading,
            disabled: parseFloat(this.amount || '0') <= 0,
          },
          app.translator.trans('huoxin-money-reward.lib.modal.submit')
        )
      ),
    ]);
  }

  refresh() {
    this.previewCount = null;

    this.request(true).then((response) => {
      this.previewCount = response.userMatchCount;
      m.redraw();
    });
  }

  request(dryRun: boolean = false): Promise<SendMoneyResponse> {
    return app.request<SendMoneyResponse>({
      method: 'POST',
      url: app.forum.attribute('apiUrl') + '/money-reward/send-to-all',
      errorHandler: this.onerror.bind(this),
      body: {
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
