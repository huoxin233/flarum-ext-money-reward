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
import RewardRecord from './RewardRecord';

interface PostRewardsAttrs extends ComponentAttrs {
  post: Post;
}

export default class PostRewards extends Component<PostRewardsAttrs> {
  view() {
    const rewards = this.attrs.post.moneyRewards();

    if (!Array.isArray(rewards) || rewards.length === 0) {
      return null;
    }

    return (
      <div className="PostMoneyRewards">
        <h4>{app.translator.trans('huoxin-money-reward.forum.post.section')}</h4>
        <ul className="MoneyRewardRecords">
          {rewards.map((reward) => (
            <RewardRecord reward={reward} />
          ))}
        </ul>
      </div>
    );
  }
}
