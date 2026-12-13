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
import PostControls from 'flarum/forum/utils/PostControls';
import type Post from 'flarum/common/models/Post';
import type ItemList from 'flarum/common/utils/ItemList';
import type UserPage from 'flarum/forum/components/UserPage';
import type CommentPost from 'flarum/forum/components/CommentPost';
import type Mithril from 'mithril';
import RewardModal from './components/RewardModal';
import PostRewards from './components/PostRewards';
import MoneyReceivedNotification from './components/MoneyReceivedNotification';

export { default as extend } from './extend';

app.initializers.add('huoxin-money-reward', () => {
  app.notificationComponents.moneyToAll = MoneyReceivedNotification;

  extendMethod('flarum/forum/components/UserPage', 'navItems', function (this: UserPage, items: ItemList<Mithril.Children>) {
    if (!this.user || !this.user.attribute('canSeeMoneyRewardHistory')) {
      return;
    }

    items.add(
      'money-rewards',
      <LinkButton
        href={app.route('userMoneyRewardHistory', {
          username: this.user.slug(),
        })}
        icon="fas fa-money-bill"
      >
        {app.translator.trans('huoxin-money-reward.forum.profile.nav')}
      </LinkButton>
    );
  });

  extendMethod(PostControls, 'userControls', function (items: ItemList<Mithril.Children>, post: Post) {
    if (!post.attribute('rewardWithMoney')) {
      return;
    }

    items.add(
      'money-reward',
      <Button
        onclick={() => {
          app.modal.show(RewardModal, {
            post,
          });
        }}
        icon="fas fa-gift"
      >
        {app.translator.trans('huoxin-money-reward.forum.post.action')}
      </Button>
    );
  });

  extendMethod('flarum/forum/components/CommentPost', 'content', function (this: CommentPost, content: Mithril.Children[]) {
    content.push(<PostRewards post={this.attrs.post} />);
  });
});
