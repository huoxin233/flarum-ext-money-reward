/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import { extend } from 'flarum/common/extend';
import app from 'flarum/forum/app';
import Button from 'flarum/common/components/Button';
import LinkButton from 'flarum/common/components/LinkButton';
import Model from 'flarum/common/Model';
import Post from 'flarum/common/models/Post';
import UserPage from 'flarum/forum/components/UserPage';
import CommentPost from 'flarum/forum/components/CommentPost';
import PostControls from 'flarum/forum/utils/PostControls';
import extractText from 'flarum/common/utils/extractText';
import Reward from './models/Reward';
import RewardHistoryPage from './components/RewardHistoryPage';
import RewardModal from './components/RewardModal';
import PostRewards from './components/PostRewards';
import MoneyReceivedNotification from './components/MoneyReceivedNotification';

app.initializers.add('huoxin-money-reward', () => {
  app.routes.userMoneyRewardHistory = {
    path: '/u/:username/rewards',
    component: RewardHistoryPage,
  };

  app.store.models['money-rewards'] = Reward;
  app.store.models.moneyToAll = Model;
  app.notificationComponents.moneyToAll = MoneyReceivedNotification;

  // @ts-ignore Extending Post prototype at runtime
  Post.prototype.moneyRewards = Model.hasMany('moneyRewards');

  extend(UserPage.prototype, 'navItems', function (items) {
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

  extend(PostControls, 'userControls', function (items, post: Post) {
    if (!post.attribute('rewardWithMoney')) {
      if (post.attribute('contentType') === 'comment' && app.session.user) {
        items.add(
          'money-reward',
          Button.component(
            {
              icon: 'fas fa-gift',
              className: 'disabled', // Setting just the class so you can still actually click the button
              onclick: () => {
                alert(
                  extractText(
                    app.translator.trans(
                      'huoxin-money-reward.forum.post.disallowed' + (post.user() === app.session.user ? 'Own' : 'Other')
                    )
                  )
                );
              },
            },
            app.translator.trans('huoxin-money-reward.forum.post.action')
          )
        );
      }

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

  extend(CommentPost.prototype, 'content', function (content) {
    content.push(
      PostRewards.component({
        post: this.attrs.post,
      })
    );
  });
});
