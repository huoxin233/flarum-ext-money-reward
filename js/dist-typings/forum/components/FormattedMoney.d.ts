import Component, { ComponentAttrs } from 'flarum/common/Component';
interface MoneyFormatAttrs extends ComponentAttrs {
    money: number | string;
}
export default class FormattedMoney extends Component<MoneyFormatAttrs> {
    view(): JSX.Element;
}
export {};
