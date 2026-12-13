import { m, render, findAll, matches } from '../setup';
import app from 'flarum/admin/app';
import SendMoneyModal from '../../src/admin/components/SendMoneyModal';

describe('SendMoneyModal', () => {
  beforeEach(() => {
    (app.request as jest.Mock).mockReset();
    (app.request as jest.Mock).mockResolvedValue({ userMatchCount: 42 });
    app.store.__setRecords('groups', [
      { id: () => '1', namePlural: () => 'Admins' },
      { id: () => '2', namePlural: () => 'Guests' },
      { id: () => '3', namePlural: () => 'Members' },
    ]);
  });

  it('always renders notify and suspended switches and enables submit on live input', () => {
    const modal = new SendMoneyModal();
    modal.oninit({ attrs: {} } as never);
    modal.oncreate({ attrs: {} } as never);

    let out = render(modal.view());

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

  it('supports switching targetType to groups and excluding guests', () => {
    const modal = new SendMoneyModal();
    modal.oninit({ attrs: {} } as never);
    modal.oncreate({ attrs: {} } as never);
    modal.amount = '10';

    let out = render(modal.view());
    const select = findAll(out, (v) => matches(v, 'select.FormControl'))[0];
    (select.attrs.onchange as (e: unknown) => void)({ target: { value: 'groups' } });

    out = render(modal.view());
    const checkboxes = findAll(out, (v) => v.tag === 'input' && v.attrs.type === 'checkbox');
    // 2 group checkboxes (Admins, Members — Guests excluded) + 2 switches (notify, suspended)
    expect(checkboxes.length).toBe(4);

    // Submit disabled until at least one group is selected
    let submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(true);

    (checkboxes[0].attrs.onchange as (checked: boolean) => void)(true);
    out = render(modal.view());
    submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(false);
  });

  it('renders user gambit filter input and chips in filter mode', () => {
    const modal = new SendMoneyModal();
    modal.oninit({ attrs: {} } as never);
    modal.oncreate({ attrs: {} } as never);
    modal.amount = '10';

    let out = render(modal.view());
    const select = findAll(out, (v) => matches(v, 'select.FormControl'))[0];
    (select.attrs.onchange as (e: unknown) => void)({ target: { value: 'filter' } });

    out = render(modal.view());
    expect(findAll(out, (v) => matches(v, '.SendMoneyModal-filters')).length).toBe(1);
    const chips = findAll(out, (v) => matches(v, 'button.Button.SendMoneyModal-filterChip'));
    expect(chips.length).toBe(2);

    // Submit disabled until a filter query is entered
    let submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(true);

    // Clicking the grouped chip (`is:suspended`) populates filterQuery and enables submit
    (chips[1].attrs.onclick as () => void)();
    out = render(modal.view());
    submitBtn = findAll(out, (v) => v.tag === 'button' && v.attrs.type === 'submit')[0];
    expect(submitBtn.attrs.disabled).toBe(false);
  });
});
