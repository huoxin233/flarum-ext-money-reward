import { m } from '../setup';
import Component, { ComponentAttrs } from './Component';

export default class GambitsAutocompleteDropdown extends Component<ComponentAttrs> {
  view(vnode: { attrs: ComponentAttrs; children?: unknown }) {
    return m('.AutocompleteDropdown', vnode.children);
  }
}
