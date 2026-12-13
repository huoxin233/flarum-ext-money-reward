import { m, render, findAll, matches } from '../setup';
import PostRewards from '../../src/forum/components/PostRewards';
import type Post from 'flarum/common/models/Post';

describe('PostRewards', () => {
  it('renders nothing when post has no rewards', () => {
    const post = { moneyRewards: () => false } as unknown as Post;
    const out = render(m(PostRewards as never, { post }));

    expect(out).toBeNull();
  });

  it('renders reward list when rewards exist on post', () => {
    const reward = {
      amount: () => 5,
      comment: () => null,
      postRedacted: () => false,
      createdAt: () => new Date('2026-12-13T10:00:00Z'),
      giver: () => ({ id: () => '2', slug: () => '2-alice', username: () => 'Alice' }),
      receiver: () => null,
      post: () => null,
    };

    const post = {
      moneyRewards: () => [reward],
    } as unknown as Post;

    const out = render(m(PostRewards as never, { post }));

    expect(findAll(out, (v) => matches(v, '.PostMoneyRewards')).length).toBe(1);
    expect(findAll(out, (v) => matches(v, 'li.MoneyRewardRecord')).length).toBe(1);
  });
});
