import { m, render, textContent } from '../setup';
import app from 'flarum/forum/app';
import MoneyReceivedNotification from '../../src/forum/components/MoneyReceivedNotification';

const forum = app.forum as unknown as {
  __setAttributes: (attrs: Record<string, unknown>) => void;
};

beforeEach(() => {
  forum.__setAttributes({
    'huoxin-money-with-history.money_name': '[money] Credits',
  });
});

describe('MoneyReceivedNotification', () => {
  it('renders formatted amount translation when no custom message is given', () => {
    const notification = {
      content: () => ({ amount: 50, message: null }),
    };

    const out = render(m(MoneyReceivedNotification as never, { notification }));

    expect(textContent(out)).toContain('huoxin-money-reward.forum.notification.moneyReceived(amount=50 Credits)');
  });

  it('renders custom message when provided', () => {
    const notification = {
      content: () => ({ amount: 50, message: 'Holiday Bonus: 50 Credits!' }),
    };

    const out = render(m(MoneyReceivedNotification as never, { notification }));

    expect(textContent(out)).toContain('Holiday Bonus: 50 Credits!');
  });
});
