import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class Pill extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    return m(
      'span.Pill',
      { className: vnode.attrs.className },
      m('span.Pill-content', vnode.children),
      vnode.attrs.deletable ? m('button', { type: 'button', onclick: vnode.attrs.ondelete }) : null
    );
  }
}
