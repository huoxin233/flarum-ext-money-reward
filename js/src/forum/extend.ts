/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import Extend from 'flarum/common/extenders';
import Post from 'flarum/common/models/Post';
import UserPageResolver from 'flarum/forum/resolvers/UserPageResolver';
import Reward from './models/Reward';
import MoneyToAllRecord from './models/MoneyToAllRecord';
import RewardHistoryPage from './components/RewardHistoryPage';

const extenders = [
  new Extend.Store().add('money-reward', Reward).add('moneyToAll', MoneyToAllRecord),

  new Extend.Model(Post).hasMany<Reward>('moneyRewards'),

  new Extend.Routes().add('userMoneyRewardHistory', '/u/:username/money-reward', RewardHistoryPage, UserPageResolver),
];

export default extenders;
