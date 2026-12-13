import Extend from 'flarum/common/extenders';
import app from 'flarum/admin/app';
import Button from 'flarum/common/components/Button';
import SendMoneyModal from './components/SendMoneyModal';

export default [
  new Extend.Admin()
    .customSetting(() => {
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
    .setting(() => ({
      type: 'switch',
      setting: 'huoxin-money-reward.create_money_by_default',
      label: app.translator.trans('huoxin-money-reward.admin.settings.createMoneyByDefault'),
    }))
    .setting(() => ({
      type: 'switch',
      setting: 'huoxin-money-reward.reward_private_posts',
      label: app.translator.trans('huoxin-money-reward.admin.settings.rewardPrivatePosts'),
    }))
    .setting(() => ({
      type: 'text',
      setting: 'huoxin-money-reward.preselection',
      label: app.translator.trans('huoxin-money-reward.admin.settings.preselection'),
    }))
    .setting(() => ({
      type: 'number',
      setting: 'huoxin-money-reward.min',
      label: app.translator.trans('huoxin-money-reward.admin.settings.min'),
      min: 0,
    }))
    .setting(() => ({
      type: 'number',
      setting: 'huoxin-money-reward.max',
      label: app.translator.trans('huoxin-money-reward.admin.settings.max'),
      min: 0,
    }))
    .setting(() => ({
      type: 'number',
      setting: 'huoxin-money-reward.decimals',
      label: app.translator.trans('huoxin-money-reward.admin.settings.decimals'),
      min: 0,
    }))
    .permission(
      () => ({
        permission: 'huoxin-money-reward.seeMoneyRewardHistory',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.seeMoneyRewardHistory'),
        allowGuest: true,
      }),
      'view'
    )
    .permission(
      () => ({
        permission: 'discussion.huoxin-money-reward.rewardPostsWithMoney',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.rewardWithMoney'),
      }),
      'reply'
    )
    .permission(
      () => ({
        permission: 'huoxin-money-reward.customAmounts',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.customAmounts'),
      }),
      'reply'
    )
    .permission(
      () => ({
        permission: 'huoxin-money-reward.createMoney',
        icon: 'fas fa-money-bill',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.createMoney'),
      }),
      'moderate'
    )
    .permission(
      () => ({
        permission: 'huoxin-money-reward.auditPrivateRewards',
        icon: 'fas fa-user-shield',
        label: app.translator.trans('huoxin-money-reward.admin.permissions.auditPrivateRewards'),
      }),
      'moderate'
    ),
];
