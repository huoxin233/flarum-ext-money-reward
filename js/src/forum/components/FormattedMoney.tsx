/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import Component, { ComponentAttrs } from 'flarum/common/Component';
import formatMoney from '../utils/formatMoney';

interface MoneyFormatAttrs extends ComponentAttrs {
  money: number | string;
}

export default class FormattedMoney extends Component<MoneyFormatAttrs> {
  view() {
    return <span>{formatMoney(this.attrs.money)}</span>;
  }
}
