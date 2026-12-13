import { m, render, findAll, matches } from '../setup';
import app from 'flarum/forum/app';
import RewardModal from '../../src/forum/components/RewardModal';
import type Post from 'flarum/common/models/Post';

describe('RewardModal', () => {
  beforeEach(() => {
    app.forum.__setAttributes({
      apiUrl: '/api',
      huoxinMoneyRewardPreselection: ['5', '10'],
      huoxinMoneyRewardCustomAmounts: true,
      huoxinMoneyRewardCustomAmountsMin: 1,
      huoxinMoneyRewardCustomAmountsDecimals: 2,
    });
    (app.request as jest.Mock).mockReset();
    (app.request as jest.Mock).mockResolvedValue({ data: { type: 'money-reward', id: '1' } });
  });

  it('renders native Flarum preset buttons instead of raw radio inputs and posts JSON:API reward payload', async () => {
    const post = {
      id: () => '99',
      number: () => 2,
      user: () => ({ id: () => '3', username: () => 'Bob', displayName: () => 'Bob' }),
    } as unknown as Post;

    const modal = new RewardModal();
    modal.oninit({ attrs: { post } } as never);

    let out = render(modal.view());

    expect(findAll(out, (v) => v.tag === 'input' && v.attrs.type === 'radio').length).toBe(0);
    const presetButtons = findAll(out, (v) => matches(v, '.MoneyRewardModal-presets'))[0];
    expect(presetButtons).toBeDefined();

    const customButton = findAll(presetButtons, (v) => v.tag === 'button')[2];
    (customButton.attrs.onclick as () => void)();

    out = render(modal.view());
    const customInput = findAll(out, (v) => matches(v, 'input.FormControl') && v.attrs.type === 'number')[0];
    (customInput.attrs.oninput as (e: unknown) => void)({ target: { value: '12.5' } });

    modal.onsubmit(new Event('submit'));
    await Promise.resolve();

    expect(app.request).toHaveBeenCalledWith(
      expect.objectContaining({
        method: 'POST',
        url: '/api/money-reward',
        body: expect.objectContaining({
          data: expect.objectContaining({
            type: 'money-reward',
            attributes: expect.objectContaining({ amount: 12.5 }),
            relationships: { post: { data: { type: 'posts', id: '99' } } },
          }),
        }),
      })
    );
  });
});
