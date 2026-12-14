import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class UserSearchResult extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    const user = vnode.attrs.user as { id?: () => string; username?: () => string } | undefined;

    return m(
      'li.UserSearchResult',
      { onclick: vnode.attrs.disabled ? undefined : vnode.attrs.onclick },
      m('button', { type: 'button', disabled: vnode.attrs.disabled }, user?.username?.() ?? '', vnode.children)
    );
  }
}
