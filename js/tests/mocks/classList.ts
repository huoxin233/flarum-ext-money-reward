export default function classList(...args: unknown[]): string {
  const classes: string[] = [];

  for (const arg of args) {
    if (!arg) continue;
    if (typeof arg === 'string') {
      classes.push(arg);
    } else if (typeof arg === 'object') {
      for (const [key, val] of Object.entries(arg as Record<string, unknown>)) {
        if (val) classes.push(key);
      }
    }
  }

  return classes.join(' ');
}
