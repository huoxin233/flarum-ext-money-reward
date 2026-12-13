import { jest } from '@jest/globals';

const forumAttributes: Record<string, unknown> = {};

const app = {
  forum: {
    attribute<T = unknown>(key: string): T {
      return forumAttributes[key] as T;
    },
    __setAttributes(attrs: Record<string, unknown>) {
      for (const k of Object.keys(forumAttributes)) {
        delete forumAttributes[k];
      }
      Object.assign(forumAttributes, attrs);
    },
  },
  session: {
    user: {
      id: () => '1',
      slug: () => '1-admin',
      attribute<T = unknown>(key: string): T {
        return (key === 'money' ? 100 : undefined) as T;
      },
    },
  },
  translator: {
    trans(key: string, params: Record<string, unknown> = {}) {
      const suffix = Object.entries(params)
        .map(([k, v]) => `${k}=${String(v)}`)
        .join(',');
      return suffix ? `${key}(${suffix})` : key;
    },
  },
  route: Object.assign((name: string) => `/${name}`, {
    user: (user: { slug?: () => string; id?: () => string }) => `/u/${user.slug ? user.slug() : user.id?.() || '1'}`,
    post: (post: { id?: () => string }) => `/d/1/${post.id?.() || '1'}`,
  }),
  request: jest.fn(),
  alerts: { show: jest.fn() },
  modal: { show: jest.fn() },
  store: {
    models: {} as Record<string, unknown>,
    pushPayload: jest.fn((p: { data?: unknown }) => p?.data ?? []),
  },
  notificationComponents: {} as Record<string, unknown>,
  routes: {} as Record<string, unknown>,
  initializers: { add: jest.fn() },
  extensionData: {
    for: () => ({
      registerSetting: () => app.extensionData.for(),
      registerPermission: () => app.extensionData.for(),
    }),
  },
  setTitle: jest.fn(),
};

export default app;
