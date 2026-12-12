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
import Post from 'flarum/common/models/Post';
import Reward from '../models/Reward';
import RewardRecord from './RewardRecord';

interface PostRewardsAttrs extends ComponentAttrs {
  post: Post;
}

export default class PostRewards extends Component<PostRewardsAttrs> {
  view() {
    // @ts-ignore Post model extended at runtime via Model.hasMany('moneyRewards')
    const rewards: Reward[] | false = this.attrs.post.moneyRewards();

    if (!Array.isArray(rewards) || rewards.length === 0) {
      return null;
    }

    return m('.PostMoneyRewards', [
      m('h4', app.translator.trans('huoxin-money-reward.forum.post.section')),
      m(
        'ul.MoneyRewardRecords',
        rewards.map((reward) => RewardRecord.component({ reward }))
      ),
    ]);
  }
}
