import React from 'react'

import ConnectButton, { LoginResult } from '../ConnectButton'
import Panel from '../Panel'
import constants from '../../../shared/constants'
import { t } from '../../../shared/i18n'

import './ConnectionPanel.scss'

interface ConnectionPanelProps {
  loading?: boolean
  error?: string | null
  onLoginDone?: (result: LoginResult) => void | Promise<void>
}

const ConnectionPanel: React.FC<ConnectionPanelProps> = ({
  loading,
  error,
  onLoginDone,
}) => (
  <Panel
    title={t('connection.title')}
    classes={{ content: 'tr-wc-connectionPanelContent' }}
  >
    <span className="tr-wc-connectionStatus">
      <h3>{t('connection.notConnected')}</h3>
      <p>
        {t('connection.connectDesc')}
      </p>
      {error && (
        <p style={{ color: '#c00', fontSize: '12px', marginTop: '8px' }}>
          {t('connection.failed')} {error}
        </p>
      )}
    </span>

    <span className="tr-wc-connectButtons">
      <ConnectButton
        auth0Config={constants.auth0.production}
        label={t('connection.connect')}
        loading={loading}
        onLoginDone={onLoginDone}
      />
    </span>
  </Panel>
)

export default ConnectionPanel
