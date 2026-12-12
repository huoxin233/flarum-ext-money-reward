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
import Component, { ComponentAttrs } from 'flarum/common/Component';

interface MoneyFormatAttrs extends ComponentAttrs {
  money: number | string;
}

export default class FormattedMoney extends Component<MoneyFormatAttrs> {
  view() {
    const moneyName =
      app.forum.attribute<string>('huoxin-money-with-history.money_name') ||
      app.forum.attribute<string>('antoinefr-money.moneyname') ||
      '[money]';

    return m('span', moneyName.replace('[money]', String(this.attrs.money)));
  }
}
