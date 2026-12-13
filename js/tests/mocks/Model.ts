export default abstract class Model {
  data: { attributes?: Record<string, unknown>; relationships?: Record<string, unknown> } = {};

  static attribute<T>(name: string, transform?: (val: unknown) => T) {
    return function (this: Model): T {
      const value = this.data.attributes?.[name];
      return transform ? transform(value) : (value as T);
    };
  }

  static hasOne<T>(name: string) {
    return function (this: Model): T {
      return this.data.relationships?.[name] as T;
    };
  }

  static hasMany<T>(name: string) {
    return function (this: Model): T[] | false {
      return (this.data.relationships?.[name] as T[]) ?? false;
    };
  }

  static transformDate(value: unknown): Date | undefined {
    return value ? new Date(String(value)) : undefined;
  }
}
