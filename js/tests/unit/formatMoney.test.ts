import app from 'flarum/forum/app';
import formatMoney from '../../src/forum/utils/formatMoney';

const forum = app.forum as unknown as {
  __setAttributes: (attrs: Record<string, unknown>) => void;
};

beforeEach(() => {
  forum.__setAttributes({});
});

describe('formatMoney', () => {
  it('uses huoxin-money-with-history.money_name when present', () => {
    forum.__setAttributes({
      'huoxin-money-with-history.money_name': '[money] Coins',
      'antoinefr-money.moneyname': '$[money]',
    });

    expect(formatMoney(25)).toBe('25 Coins');
  });

  it('falls back to antoinefr-money.moneyname when money-with-history attribute is absent', () => {
    forum.__setAttributes({
      'antoinefr-money.moneyname': '$[money]',
    });

    expect(formatMoney('12.5')).toBe('$12.5');
  });

  it('falls back to [money] placeholder when no money name is configured', () => {
    expect(formatMoney(100)).toBe('100');
  });
});
