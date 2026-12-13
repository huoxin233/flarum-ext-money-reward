/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import app from 'flarum/forum/app';

export default function formatMoney(amount: number | string): string {
  const moneyName =
    app.forum.attribute<string>('huoxin-money-with-history.money_name') ||
    app.forum.attribute<string>('antoinefr-money.moneyname') ||
    '[money]';

  return moneyName.replace('[money]', String(amount));
}
