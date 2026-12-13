/*
 * This file is part of huoxin/money-reward.
 *
 * Copyright (c) 2022 Clark Winkelmann.
 * Copyright (c) 2026 huoxin.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

import type Mithril from 'mithril';
import app from 'flarum/forum/app';
import UserPage from 'flarum/forum/components/UserPage';
import Button from 'flarum/common/components/Button';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import extractText from 'flarum/common/utils/extractText';
import { ComponentAttrs } from 'flarum/common/Component';
import User from 'flarum/common/models/User';
import Reward from '../models/Reward';
import RewardRecord from './RewardRecord';

type RewardCollectionWithPayload = Reward[] & {
  payload?: {
    links?: {
      next?: string;
    };
  };
};

export default class RewardHistoryPage extends UserPage {
  loading: boolean = true;
  loadingMore: boolean = false;
  moreResults: boolean = false;
  rewards: Reward[] = [];

  oninit(vnode: Mithril.Vnode<ComponentAttrs, this>) {
    super.oninit(vnode);

    this.loadUser(m.route.param('username'));
  }

  show(user: User) {
    super.show(user);

    app.setTitle(extractText(app.translator.trans('huoxin-money-reward.forum.profile.title')));

    this.loadRewards();
  }

  loadRewards(offset: number = 0) {
    if (offset === 0) {
      this.loading = true;
      this.rewards = [];
    } else {
      this.loadingMore = true;
    }

    app.store
      .find<Reward[]>('money-reward', {
        filter: { user: this.user!.id()! },
        page: { offset },
      })
      .then((results) => {
        const typedResults = results as RewardCollectionWithPayload;
        this.rewards = offset === 0 ? results : [...this.rewards, ...results];
        this.moreResults = !!typedResults.payload?.links?.next;
        this.loading = false;
        this.loadingMore = false;
        m.redraw();
      })
      .catch(() => {
        this.loading = false;
        this.loadingMore = false;
        m.redraw();
      });
  }

  content() {
    if (this.loading) {
      return (
        <div className="MoneyRewardHistoryPage-content">
          <LoadingIndicator />
        </div>
      );
    }

    if (this.rewards.length === 0) {
      return (
        <div className="MoneyRewardHistoryPage-content">
          <div className="Placeholder">
            <p>{app.translator.trans('huoxin-money-reward.forum.profile.empty')}</p>
          </div>
        </div>
      );
    }

    return (
      <div className="MoneyRewardHistoryPage-content">
        <ul className="MoneyRewardHistoryPage MoneyRewardRecords">
          {this.rewards.map((reward) => (
            <RewardRecord reward={reward} showReceiver={true} />
          ))}
        </ul>
        {this.moreResults && (
          <div className="MoneyRewardHistoryPage-loadMore">
            <Button className="Button" loading={this.loadingMore} onclick={() => this.loadRewards(this.rewards.length)}>
              {app.translator.trans('huoxin-money-reward.forum.profile.loadMore')}
            </Button>
          </div>
        )}
      </div>
    );
  }
}
