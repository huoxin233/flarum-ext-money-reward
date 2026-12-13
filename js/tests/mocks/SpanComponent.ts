import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class SpanComponent extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    return m('span', vnode.attrs, vnode.children);
  }
}
