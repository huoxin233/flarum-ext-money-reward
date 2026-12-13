export default function extractText(vnode: unknown): string {
  if (typeof vnode === 'string' || typeof vnode === 'number') {
    return String(vnode);
  }
  if (Array.isArray(vnode)) {
    return vnode.map(extractText).join('');
  }
  return '';
}
