import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class Link extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    return m('a', vnode.attrs, vnode.children);
  }
}
