import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class Switch extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    return m('label.Checkbox.Switch', [
      m('input', { type: 'checkbox', checked: !!vnode.attrs.state, onchange: vnode.attrs.onchange }),
      vnode.children,
    ]);
  }
}
