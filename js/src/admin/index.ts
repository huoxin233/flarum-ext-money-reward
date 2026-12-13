/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import app from 'flarum/admin/app';
import Button from 'flarum/common/components/Button';
import SendMoneyModal from './components/SendMoneyModal';

app.initializers.add('huoxin-money-reward', () => {
  app.extensionData
    .for('huoxin-money-reward')
    .registerSetting(() => {
      return m(
        '.Form-group',
        Button.component(
          {
            className: 'Button',
            onclick: () => {
              app.modal.show(SendMoneyModal);
            },
          },
          app.translator.trans('huoxin-money-reward.admin.settings.send')
        )
      );
    })
    .registerSetting({
      type: 'switch',
      setting: 'huoxin-money-reward.create_money_by_default',
      label: app.translator.trans('huoxin-money-reward.admin.settings.createMoneyByDefault'),
    })
    .registerSetting({
      type: 'switch',
      setting: 'huoxin-money-reward.reward_private_posts',
      label: app.translator.trans('huoxin-money-reward.admin.settings.rewardPrivatePosts'),
    })
    .registerSetting({
      type: 'text',
      setting: 'huoxin-money-reward.preselection',
      label: app.translator.trans('huoxin-money-reward.admin.settings.preselection'),
    })
    .registerSetting({
      type: 'number',
      setting: 'huoxin-money-reward.min',
      label: app.translator.trans('huoxin-money-reward.admin.settings.min'),
      min: 0,
    })
    .registerSetting({
      type: 'number',
      setting: 'huoxin-money-reward.max',
      label: app.translator.trans('huoxin-money-reward.admin.settings.max'),
      min: 0,
    })
    .registerSetting({
      type: 'number',
      setting: 'huoxin-money-reward.decimals',
      label: app.translator.trans('huoxin-money-reward.admin.settings.decimals'),
      min: 0,
    })
    .registerPermission(
      {
        permission: 'huoxin-money-reward.seeMoneyRewardHistory',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.seeMoneyRewardHistory'),
        allowGuest: true,
      },
      'view'
    )
    .registerPermission(
      {
        permission: 'discussion.huoxin-money-reward.rewardPostsWithMoney',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.rewardWithMoney'),
      },
      'reply'
    )
    .registerPermission(
      {
        permission: 'huoxin-money-reward.customAmounts',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.customAmounts'),
      },
      'reply'
    )
    .registerPermission(
      {
        permission: 'huoxin-money-reward.createMoney',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.createMoney'),
      },
      'moderate'
    )
    .registerPermission(
      {
        permission: 'huoxin-money-reward.auditPrivateRewards',
        icon: 'fas fa-user-shield',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.auditPrivateRewards'),
      },
      'moderate'
    );
});
