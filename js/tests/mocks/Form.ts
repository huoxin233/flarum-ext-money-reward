import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class Form extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    return m('form.Form', vnode.attrs, vnode.children);
  }
}
