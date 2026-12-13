import { jest } from '@jest/globals';
import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export interface IInternalModalAttrs extends ComponentAttrs {}
export interface IFormModalAttrs extends ComponentAttrs {}

export default abstract class Modal<T extends IInternalModalAttrs = IInternalModalAttrs> extends Component<T> {
  loading: boolean = false;
  hide = jest.fn();
  onerror = jest.fn();

  abstract className(): string;
  abstract title(): unknown;
  abstract content(): unknown;

  view() {
    return m('.Modal', { className: this.className() }, [m('.Modal-header', this.title()), this.content()]);
  }
}
