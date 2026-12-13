/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import app from 'flarum/forum/app';
import Notification from 'flarum/forum/components/Notification';
import formatMoney from '../utils/formatMoney';

interface MoneyReceivedContent {
  amount: number;
  message: string | null;
}

export default class MoneyReceivedNotification extends Notification {
  icon() {
    return 'fas fa-money-bill';
  }

  href() {
    return app.route.user(app.session.user!);
  }

  content() {
    const { amount, message } = this.attrs.notification.content<MoneyReceivedContent>();

    if (message) {
      return message;
    }

    return app.translator.trans('huoxin-money-reward.forum.notification.moneyReceived', {
      amount: formatMoney(amount),
    });
  }

  excerpt() {
    return null;
  }
}
