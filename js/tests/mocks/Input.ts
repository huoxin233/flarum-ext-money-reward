import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class Input extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs }) {
    const onchange = vnode.attrs.onchange as ((value: string) => void) | undefined;

    return m('.Input', [
      m('input.FormControl', {
        type: vnode.attrs.type || 'text',
        value: vnode.attrs.value || '',
        disabled: vnode.attrs.disabled,
        placeholder: vnode.attrs.placeholder,
        oninput: (e: { target?: { value?: string } }) => onchange?.(e?.target?.value ?? ''),
      }),
    ]);
  }
}
