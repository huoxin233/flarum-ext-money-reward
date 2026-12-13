/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import { extend as extendMethod } from 'flarum/common/extend';
import app from 'flarum/forum/app';
import Button from 'flarum/common/components/Button';
import LinkButton from 'flarum/common/components/LinkButton';
import Post from 'flarum/common/models/Post';
import UserPage from 'flarum/forum/components/UserPage';
import CommentPost from 'flarum/forum/components/CommentPost';
import PostControls from 'flarum/forum/utils/PostControls';
import RewardModal from './components/RewardModal';
import PostRewards from './components/PostRewards';
import MoneyReceivedNotification from './components/MoneyReceivedNotification';

export { default as extend } from './extend';

app.initializers.add('huoxin-money-reward', () => {
  app.notificationComponents.moneyToAll = MoneyReceivedNotification;

  extendMethod(UserPage.prototype, 'navItems', function (items) {
    if (!this.user || !this.user.attribute('canSeeMoneyRewardHistory')) {
      return;
    }

    items.add(
      'money-rewards',
      LinkButton.component(
        {
          href: app.route('userMoneyRewardHistory', {
            username: this.user.slug(),
          }),
          icon: 'fas fa-money-bill',
        },
        app.translator.trans('huoxin-money-reward.forum.profile.nav')
      )
    );
  });

  extendMethod(PostControls, 'userControls', function (items, post: Post) {
    if (!post.attribute('rewardWithMoney')) {
      return;
    }

    items.add(
      'money-reward',
      Button.component(
        {
          onclick: () => {
            app.modal.show(RewardModal, {
              post,
            });
          },
          icon: 'fas fa-gift',
        },
        app.translator.trans('huoxin-money-reward.forum.post.action')
      )
    );
  });

  extendMethod(CommentPost.prototype, 'content', function (content) {
    content.push(
      PostRewards.component({
        post: this.attrs.post,
      })
    );
  });
});
