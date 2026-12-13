export enum GambitType {
  KeyValue = 'keyValue',
  Grouped = 'grouped',
}

export default interface IGambit<T extends GambitType = GambitType> {
  type: T;
  enabled(): boolean;
  suggestion(): T extends GambitType.Grouped ? { group: string; key: string | string[] } : { key: string; hint?: string };
}
