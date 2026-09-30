import { createElement } from '@wordpress/element'

import './admin.scss'
import AdminApp from './admin/AdminApp'
import { mount } from './shared/mount'

// eslint-disable-next-line import/prefer-default-export
export const appElement = document.getElementById('trunkrs-wc-settings')

if (appElement) {
  mount(appElement, createElement(AdminApp))
}
