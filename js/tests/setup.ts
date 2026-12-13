export interface TestVnode {
  tag:
    | string
    | (new () => {
        attrs: Record<string, unknown>;
        oninit?: (v: TestVnode) => void;
        oncreate?: (v: TestVnode) => void;
        view: (v: TestVnode) => unknown;
      });
  attrs: Record<string, unknown>;
  children: unknown[];
}

function normalizeChildren(children: unknown): unknown[] {
  if (children === undefined || children === null || children === false) {
    return [];
  }
  return Array.isArray(children) ? children : [children];
}

export function m(tag: TestVnode['tag'], attrsOrChildren?: Record<string, unknown> | unknown, maybeChildren?: unknown): TestVnode {
  let attrs: Record<string, unknown> = {};
  let children: unknown;

  if (attrsOrChildren !== null && typeof attrsOrChildren === 'object' && !Array.isArray(attrsOrChildren) && !('tag' in (attrsOrChildren as object))) {
    attrs = attrsOrChildren as Record<string, unknown>;
    children = maybeChildren;
  } else {
    children = attrsOrChildren;
  }

  return {
    tag,
    attrs,
    children: normalizeChildren(children),
  };
}

(m as unknown as { redraw: () => void }).redraw = () => {};

export function render(node: unknown): unknown {
  if (node === null || node === undefined || typeof node === 'boolean' || typeof node === 'string' || typeof node === 'number') {
    return node;
  }

  if (Array.isArray(node)) {
    return node.map(render);
  }

  const vnode = node as TestVnode;

  if (typeof vnode.tag === 'function') {
    const instance = new vnode.tag();
    instance.attrs = vnode.attrs;
    instance.oninit?.(vnode);
    const viewResult = instance.view(vnode);
    instance.oncreate?.(vnode);
    return render(viewResult);
  }

  return {
    ...vnode,
    children: vnode.children.map(render),
  };
}

export function findAll(node: unknown, predicate: (v: TestVnode) => boolean): TestVnode[] {
  const results: TestVnode[] = [];

  function walk(current: unknown) {
    if (!current || typeof current !== 'object') {
      return;
    }
    if (Array.isArray(current)) {
      current.forEach(walk);
      return;
    }
    const v = current as TestVnode;
    if (typeof v.tag === 'string' && predicate(v)) {
      results.push(v);
    }
    if (Array.isArray(v.children)) {
      v.children.forEach(walk);
    }
  }

  walk(node);
  return results;
}

export function textContent(node: unknown): string {
  if (node === null || node === undefined || typeof node === 'boolean') {
    return '';
  }
  if (typeof node === 'string' || typeof node === 'number') {
    return String(node);
  }
  if (Array.isArray(node)) {
    return node.map(textContent).join('');
  }
  const v = node as TestVnode;
  return Array.isArray(v.children) ? v.children.map(textContent).join('') : '';
}

beforeAll(() => {
  (globalThis as unknown as { m: typeof m }).m = m;
});
