import { m } from '../setup';

export interface ComponentAttrs {
  [key: string]: unknown;
}

export default abstract class Component<CustomAttrs extends ComponentAttrs = ComponentAttrs> {
  attrs!: CustomAttrs;

  static component<T extends ComponentAttrs>(this: new () => Component<T>, attrs: T = {} as T, children?: unknown) {
    return m(this as unknown as never, attrs, children);
  }

  oninit(vnode: { attrs: CustomAttrs }) {
    this.attrs = vnode.attrs;
  }

  oncreate(_vnode?: unknown) {}

  onupdate(_vnode?: unknown) {}

  onremove(_vnode?: unknown) {}

  onbeforeupdate(vnode: { attrs: CustomAttrs }) {
    this.attrs = vnode.attrs;
  }

  abstract view(vnode: { attrs: CustomAttrs }): unknown;
}
