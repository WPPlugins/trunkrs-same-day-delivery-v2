import React from 'react'

import ConfigProvider from './providers/Config/Provider'
import AppContainer from './components/AppContainer'
import { setLocale } from '../shared/i18n'

// Printed by TRUNKRS_WC_AssetLoader via wp_add_inline_script().
const initialConfig =
  (window as unknown as { trunkrsAdminConfig?: { locale?: string } }).trunkrsAdminConfig ?? {}

setLocale(initialConfig?.locale ?? 'nl_NL')

const AdminApp: React.FC = () => (
  <ConfigProvider>
    <AppContainer />
  </ConfigProvider>
)

export default AdminApp
