import { m } from '../setup';

export default function helper(value: unknown) {
  return m('span', String(value ?? ''));
}
