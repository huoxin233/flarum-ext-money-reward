import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class BasicComponent extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    return m('button', vnode.attrs, vnode.children);
  }
}
