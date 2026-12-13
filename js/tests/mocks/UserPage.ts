import { jest } from '@jest/globals';
import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class UserPage extends Component<ComponentAttrs> {
  user: unknown = null;
  loadUser = jest.fn();
  show(user: unknown) {
    this.user = user;
  }
  content(): unknown {
    return null;
  }
  view() {
    return m('.UserPage', this.content());
  }
}
