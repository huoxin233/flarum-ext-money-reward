/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import Model from 'flarum/common/Model';
import Post from 'flarum/common/models/Post';
import User from 'flarum/common/models/User';

export default class Reward extends Model {
  amount = Model.attribute<number>('amount');
  newMoney = Model.attribute<boolean>('newMoney');
  comment = Model.attribute<string | null>('comment');
  postRedacted = Model.attribute<boolean>('postRedacted');
  createdAt = Model.attribute('createdAt', Model.transformDate);
  post = Model.hasOne<Post>('post');
  giver = Model.hasOne<User>('giver');
  receiver = Model.hasOne<User>('receiver');
}
