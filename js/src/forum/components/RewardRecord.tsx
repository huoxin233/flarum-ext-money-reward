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
import Link from 'flarum/common/components/Link';
import Avatar from 'flarum/common/components/Avatar';
import humanTime from 'flarum/common/helpers/humanTime';
import Icon from 'flarum/common/components/Icon';
import username from 'flarum/common/helpers/username';
import Reward from '../models/Reward';
import FormattedMoney from './FormattedMoney';

interface RewardRecordAttrs extends ComponentAttrs {
  reward: Reward;
  showReceiver?: boolean;
}

export default class RewardRecord extends Component<RewardRecordAttrs> {
  view() {
    const { reward, showReceiver } = this.attrs;

    const giver = reward.giver() || null;
    const receiver = reward.receiver() || null;
    const post = reward.post();

    const giverContent = [<Avatar user={giver} />, username(giver)];
    const receiverContent = [<Avatar user={receiver} />, username(receiver)];
    const comment = reward.comment();

    return (
      <li className="MoneyRewardRecord">
        <span className="MoneyRewardRecordIcon">
          <Icon name="fas fa-gift" />
        </span>
        <span className="MoneyRewardRecordDate">{humanTime(reward.createdAt()!)}</span>
        <span className="MoneyRewardRecordAmount">
          <FormattedMoney money={reward.amount()} />
        </span>
        <span className="MoneyRewardRecordGiver">
          {' '}
          {app.translator.trans('huoxin-money-reward.forum.record.from')}{' '}
          {giver ? (
            <Link className="MoneyRewardRecordUser" href={app.route.user(giver)}>
              {giverContent}
            </Link>
          ) : (
            <span className="MoneyRewardRecordUser">{giverContent}</span>
          )}
        </span>
        {showReceiver && (
          <span className="MoneyRewardRecordReceiver">
            {' '}
            {app.translator.trans('huoxin-money-reward.forum.record.to')}{' '}
            {receiver ? (
              <Link className="MoneyRewardRecordUser" href={app.route.user(receiver)}>
                {receiverContent}
              </Link>
            ) : (
              <span className="MoneyRewardRecordUser">{receiverContent}</span>
            )}
          </span>
        )}
        {showReceiver && post ? (
          <span className="MoneyRewardRecordPost">
            {' '}
            {app.translator.trans('huoxin-money-reward.forum.record.post', {
              number: post.number(),
              title: post.discussion()?.title() || 'N/A',
              a: <Link href={app.route.post(post)} />,
            })}
          </span>
        ) : showReceiver && reward.postRedacted() ? (
          <span className="MoneyRewardRecordPost MoneyRewardRecordPost--private">
            {' '}
            {app.translator.trans('huoxin-money-reward.forum.record.privatePost')}
          </span>
        ) : null}
        {comment && (
          <div className="MoneyRewardRecordComment">
            <span className="MoneyRewardRecordCommentLabel">{app.translator.trans('huoxin-money-reward.forum.record.comment')}</span>{' '}
            <span className="MoneyRewardRecordCommentContent">{comment}</span>
          </div>
        )}
      </li>
    );
  }
}
