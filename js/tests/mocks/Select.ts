import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class Select extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs }) {
    const options = (vnode.attrs.options as Record<string, string>) || {};
    const onchange = vnode.attrs.onchange as ((value: string) => void) | undefined;

    return m(
      'select.FormControl',
      {
        value: vnode.attrs.value,
        disabled: vnode.attrs.disabled,
        onchange: (e: { target?: { value?: string } }) => onchange?.(e?.target?.value ?? ''),
      },
      Object.entries(options).map(([key, label]) => m('option', { value: key }, label))
    );
  }
}
