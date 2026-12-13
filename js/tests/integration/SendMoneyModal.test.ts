import { m, render, findAll } from '../setup';
import app from 'flarum/admin/app';
import SendMoneyModal from '../../src/admin/components/SendMoneyModal';

describe('SendMoneyModal', () => {
  beforeEach(() => {
    (app.request as jest.Mock).mockReset();
    (app.request as jest.Mock).mockResolvedValue({ userMatchCount: 42 });
  });

  it('always renders notify and suspended switches and enables submit on live input', () => {
    const modal = new SendMoneyModal();
    modal.oninit({ attrs: {} } as never);
    modal.oncreate({ attrs: {} } as never);

    let out = render(modal.view());

    const switches = findAll(out, (v) => v.tag === 'input' && v.attrs.type === 'checkbox');
    expect(switches.length).toBe(2);

    const amountInput = findAll(out, (v) => v.tag === 'input.FormControl' && v.attrs.type === 'number')[0];
    let submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(true);

    (amountInput.attrs.oninput as (e: unknown) => void)({ target: { value: '10' } });
    out = render(modal.view());
    submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(false);
  });
});
