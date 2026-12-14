import { m, render, findAll, matches } from '../setup';
import app from 'flarum/admin/app';
import SendMoneyModal from '../../src/admin/components/SendMoneyModal';

describe('SendMoneyModal', () => {
  beforeEach(() => {
    (app.request as jest.Mock).mockReset();
    (app.request as jest.Mock).mockResolvedValue({ userMatchCount: 42 });
    app.store.__setRecords('groups', [
      { id: () => '1', nameSingular: () => 'Admin', namePlural: () => 'Admins', icon: () => 'fas fa-wrench' },
      { id: () => '2', nameSingular: () => 'Guest', namePlural: () => 'Guests', icon: () => null },
      { id: () => '3', nameSingular: () => 'Member', namePlural: () => 'Members', icon: () => null },
    ]);
    app.store.__setRecords('users', [{ id: () => '10', username: () => 'alice', displayName: () => 'Alice' }]);
  });

  it('defaults to Member group pill in unified Recipients box and enables submit on amount input', () => {
    const modal = new SendMoneyModal();
    modal.oninit({ attrs: {} } as never);
    modal.oncreate({ attrs: {} } as never);

    let out = render(modal.view());

    // Recipients box is rendered at the top with default Member Pill
    const pills = findAll(out, (v) => matches(v, 'span.Pill'));
    expect(pills.length).toBe(1);

    const switches = findAll(out, (v) => v.tag === 'input' && v.attrs.type === 'checkbox');
    expect(switches.length).toBe(2);

    const amountInput = findAll(out, (v) => matches(v, 'input.FormControl') && v.attrs.type === 'number')[0];
    let submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(true);

    (amountInput.attrs.oninput as (e: unknown) => void)({ target: { value: '10' } });
    out = render(modal.view());
    submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(false);
  });

  it('supports mixing groups and users in unified Recipients dropdown without Guests', () => {
    const modal = new SendMoneyModal();
    modal.oninit({ attrs: {} } as never);
    modal.oncreate({ attrs: {} } as never);
    modal.amount = '10';

    // Remove default Members pill
    let out = render(modal.view());
    const removeDefault = findAll(out, (v) => matches(v, 'span.Pill'))[0];
    const deleteBtn = findAll(removeDefault, (v) => v.tag === 'button')[0];
    (deleteBtn.attrs.onclick as () => void)();

    out = render(modal.view());
    expect(findAll(out, (v) => matches(v, 'span.Pill')).length).toBe(0);
    let submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(true);

    // Focusing recipient input opens unified dropdown with non-Guest groups
    const recipientInput = findAll(out, (v) => matches(v, 'input.SendMoneyModal-recipientInput'))[0];
    (recipientInput.attrs.onfocus as () => void)();

    out = render(modal.view());
    const groupOptions = findAll(out, (v) => matches(v, 'li.SendMoneyModal-groupOption'));
    expect(groupOptions.length).toBe(2); // Admins + Members (Guests excluded)

    // Pick Admins group
    (findAll(groupOptions[0], (v) => v.tag === 'button')[0].attrs.onclick as () => void)();
    out = render(modal.view());
    expect(findAll(out, (v) => matches(v, 'span.Pill')).length).toBe(1);
    submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(false);
  });

  it('toggles to gambit filter mode and updates submit state on filter input', () => {
    const modal = new SendMoneyModal();
    modal.oninit({ attrs: {} } as never);
    modal.oncreate({ attrs: {} } as never);
    modal.amount = '10';

    let out = render(modal.view());
    const toggleBtn = findAll(out, (v) => matches(v, 'button.SendMoneyModal-modeToggle'))[0];
    (toggleBtn.attrs.onclick as () => void)();

    out = render(modal.view());
    const filterInput = findAll(out, (v) => matches(v, 'input.FormControl') && v.attrs.type === 'search')[0];
    expect(filterInput).toBeDefined();

    let submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(true);

    (filterInput.attrs.oninput as (e: unknown) => void)({ target: { value: 'is:suspended' } });
    out = render(modal.view());
    submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(false);
  });
});
