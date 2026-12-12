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
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import extractText from 'flarum/common/utils/extractText';
import { ApiPayloadPlural } from 'flarum/common/Store';
import { ComponentAttrs } from 'flarum/common/Component';
import User from 'flarum/common/models/User';
import Reward from '../models/Reward';
import RewardRecord from './RewardRecord';

export default class RewardHistoryPage extends UserPage {
  loading: boolean = true;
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

  loadRewards() {
    app
      .request<ApiPayloadPlural>({
        method: 'GET',
        url: app.forum.attribute('apiUrl') + '/users/' + this.user!.id() + '/money-rewards',
      })
      .then((payload) => {
        this.rewards = app.store.pushPayload<Reward[]>(payload);
        this.loading = false;
        m.redraw();
      })
      .catch(() => {
        this.loading = false;
        m.redraw();
      });
  }

  content() {
    if (this.loading) {
      return LoadingIndicator.component();
    }

    return m('ul.MoneyRewardHistoryPage.MoneyRewardRecords', [
      this.rewards.map((reward) => RewardRecord.component({ reward, showReceiver: true })),
    ]);
  }
}
