import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default abstract class Notification extends Component<ComponentAttrs> {
  abstract icon(): string;
  abstract href(): string;
  abstract content(): unknown;
  abstract excerpt(): unknown;

  view() {
    return m('a.Notification', { href: this.href() }, [m('span.Notification-content', this.content())]);
  }
}
