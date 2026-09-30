import React from 'react'

import Check from '../vectors/Check'
import Linkout from '../vectors/Linkout'

import Button from '../Button'
import Panel from '../Panel'
import { t } from '../../../shared/i18n'

import './DetailsPanel.scss'

interface DetailsPanelProps {
  integrationId: string
  organizationId: string
  organizationName: string
  portalFrontendUrl: string
  isWorking?: boolean
  onDisconnect?: () => void | Promise<void>
}

const DetailsPanel: React.FC<DetailsPanelProps> = ({
  integrationId,
  organizationId,
  organizationName,
  portalFrontendUrl,
  isWorking,
  onDisconnect,
}) => {
  const manageUrl = `${portalFrontendUrl}/${organizationId}/settings/integrations/${integrationId}`

  return (
    <Panel
      title={t('details.title')}
      footerContent={
        <span style={{ display: 'flex', gap: '8px' }}>
          <Button href={manageUrl} color="white">
            <Linkout className="tr-wc-buttonVector" />
            {t('details.manage')}
          </Button>
          <Button color="white" disabled={isWorking} onClick={onDisconnect}>
            {t('details.disconnect')}
          </Button>
        </span>
      }
    >
      <span className="tr-wc-detailsPanel-connected">
        <Check className="tr-wc-checkVector" />
        <span>
          <h3>{t('details.connected')}</h3>
          <p>{t('details.connectedDesc')}</p>
        </span>
      </span>
      <span>
        <h4>{t('details.integrationId')}</h4>
        <p>{integrationId}</p>
        <h4>{t('details.organizationId')}</h4>
        <p>{organizationId}</p>
        <h4>{t('details.organizationName')}</h4>
        <p>{organizationName}</p>
      </span>
    </Panel>
  )
}

export default DetailsPanel
