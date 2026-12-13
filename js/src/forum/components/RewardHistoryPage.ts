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
import { ApiPayloadPlural } from 'flarum/common/Store';
import { ComponentAttrs } from 'flarum/common/Component';
import User from 'flarum/common/models/User';
import Reward from '../models/Reward';
import RewardRecord from './RewardRecord';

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

    app
      .request<ApiPayloadPlural>({
        method: 'GET',
        url: app.forum.attribute('apiUrl') + '/users/' + this.user!.id() + '/money-reward',
        params: {
          page: { offset },
        },
      })
      .then((payload) => {
        const results = app.store.pushPayload<Reward[]>(payload);
        this.rewards = offset === 0 ? results : [...this.rewards, ...results];
        this.moreResults = !!payload.links?.next;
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
      return m('.MoneyRewardHistoryPage-content', LoadingIndicator.component());
    }

    if (this.rewards.length === 0) {
      return m('.MoneyRewardHistoryPage-content', m('.Placeholder', m('p', app.translator.trans('huoxin-money-reward.forum.profile.empty'))));
    }

    return m('.MoneyRewardHistoryPage-content', [
      m(
        'ul.MoneyRewardHistoryPage.MoneyRewardRecords',
        this.rewards.map((reward) => RewardRecord.component({ reward, showReceiver: true }))
      ),
      this.moreResults
        ? m(
            '.MoneyRewardHistoryPage-loadMore',
            Button.component(
              {
                className: 'Button',
                loading: this.loadingMore,
                onclick: () => this.loadRewards(this.rewards.length),
              },
              app.translator.trans('huoxin-money-reward.forum.profile.loadMore')
            )
          )
        : null,
    ]);
  }
}
