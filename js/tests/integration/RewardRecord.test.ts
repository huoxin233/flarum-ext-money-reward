import { m, render, findAll, matches, textContent } from '../setup';
import RewardRecord from '../../src/forum/components/RewardRecord';
import Reward from '../../src/forum/models/Reward';

function makeReward(overrides: Record<string, unknown> = {}): Reward {
  return {
    amount: () => 15,
    comment: () => 'Great post!',
    postRedacted: () => false,
    createdAt: () => new Date('2026-12-13T10:00:00Z'),
    giver: () => ({ id: () => '2', slug: () => '2-alice', username: () => 'Alice' }),
    receiver: () => ({ id: () => '3', slug: () => '3-bob', username: () => 'Bob' }),
    post: () => ({
      id: () => '10',
      number: () => 2,
      discussion: () => ({ title: () => 'Public Topic' }),
    }),
    ...overrides,
  } as unknown as Reward;
}

describe('RewardRecord', () => {
  it('renders post link and comment on profile when post is visible', () => {
    const out = render(m(RewardRecord as never, { reward: makeReward(), showReceiver: true }));

    expect(findAll(out, (v) => matches(v, 'span.MoneyRewardRecordAmount')).length).toBe(1);
    expect(findAll(out, (v) => matches(v, 'span.MoneyRewardRecordReceiver')).length).toBe(1);
    expect(findAll(out, (v) => matches(v, 'span.MoneyRewardRecordPost')).length).toBe(1);
    expect(findAll(out, (v) => matches(v, 'span.MoneyRewardRecordPost.MoneyRewardRecordPost--private')).length).toBe(0);
    expect(textContent(out)).toContain('Great post!');
  });

  it('renders private placeholder and hides comment when postRedacted is true', () => {
    const out = render(
      m(RewardRecord as never, {
        reward: makeReward({
          post: () => null,
          postRedacted: () => true,
          comment: () => null,
        }),
        showReceiver: true,
      })
    );

    expect(findAll(out, (v) => matches(v, 'span.MoneyRewardRecordPost.MoneyRewardRecordPost--private')).length).toBe(1);
    expect(textContent(out)).toContain('huoxin-money-reward.forum.record.privatePost');
    expect(findAll(out, (v) => matches(v, '.MoneyRewardRecordComment')).length).toBe(0);
  });

  it('omits receiver and post details when showReceiver is false', () => {
    const out = render(m(RewardRecord as never, { reward: makeReward(), showReceiver: false }));

    expect(findAll(out, (v) => matches(v, 'span.MoneyRewardRecordReceiver')).length).toBe(0);
    expect(findAll(out, (v) => matches(v, 'span.MoneyRewardRecordPost')).length).toBe(0);
  });
});
