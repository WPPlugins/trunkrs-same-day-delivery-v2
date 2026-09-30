import React from 'react'
import Panel from '../Panel'
import Button from '../Button'
import { t } from '../../../shared/i18n'

const TRUNKRS_STATES = [
  // Announcement / data
  'DATA_RECEIVED',
  // Sorting & delivery
  'SHIPMENT_SORTED',
  'SHIPMENT_SORTED_AT_SUB_DEPOT',
  'SHIPMENT_WITH_DRIVER',
  'SHIPMENT_DELIVERED',
  'SHIPMENT_DELIVERED_TO_NEIGHBOR',
  'SHIPMENT_NOT_DELIVERED',
  // Delays
  'SHIPMENT_DELAYED_AFTER_SORTED',
  'SHIPMENT_DELAYED_AFTER_SORTED_AT_SUB_DEPOT',
  'SHIPMENT_TO_BE_DESTROYED',
  // Changes
  'CHANGE_SHIPMENT_POST_PONED',
  'CHANGE_SHIPMENT_ADDRESS_CHANGED',
  // Returns
  'RETURN_SHIPMENT_TO_SENDER',
  // Exceptions — delivery
  'EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER',
  'EXCEPTION_SHIPMENT_CANCELLED_BY_TRUNKRS',
  'EXCEPTION_SHIPMENT_NOT_ARRIVED',
  'EXCEPTION_SHIPMENT_MISS_SORTED',
  'EXCEPTION_SHIPMENT_DECLINED_BY_DRIVER',
  'EXCEPTION_SHIPMENT_MISSING',
  'EXCEPTION_SHIPMENT_LOST',
  'EXCEPTION_SHIPMENT_INVESTIGATE',
  'EXCEPTION_SHIPMENT_DESTROYED',
  // Address
  'ADDRESS_CHANGE_REQUIRED',
] as const

const DEFAULT_STATUS_MAP: Partial<Record<typeof TRUNKRS_STATES[number], string>> = {
  SHIPMENT_DELIVERED:                       'completed',
  SHIPMENT_DELIVERED_TO_NEIGHBOR:           'completed',
  SHIPMENT_NOT_DELIVERED:                   'on-hold',
  RETURN_SHIPMENT_TO_SENDER:                'on-hold',
  EXCEPTION_SHIPMENT_CANCELLED_BY_SENDER:   'cancelled',
  EXCEPTION_SHIPMENT_CANCELLED_BY_TRUNKRS:  'cancelled',
  EXCEPTION_SHIPMENT_NOT_ARRIVED:           'on-hold',
  EXCEPTION_SHIPMENT_MISS_SORTED:           'on-hold',
  EXCEPTION_SHIPMENT_DECLINED_BY_DRIVER:    'on-hold',
  EXCEPTION_SHIPMENT_MISSING:               'on-hold',
  EXCEPTION_SHIPMENT_LOST:                  'on-hold',
  EXCEPTION_SHIPMENT_INVESTIGATE:           'on-hold',
  EXCEPTION_SHIPMENT_DESTROYED:             'on-hold',
  ADDRESS_CHANGE_REQUIRED:                  'on-hold',
}

const WC_STATUSES = [
  'pending',
  'processing',
  'on-hold',
  'completed',
  'cancelled',
  'refunded',
  'failed',
] as const

interface SystemPanelProps {
  isWorking: boolean
  webhookIds: Record<string, number>
  webhookUrl?: string
  webhookError?: string | null
  statusMapping: Record<string, string>
  onSyncWebhooks: () => void | Promise<void>
  onRegisterWebhook: () => void | Promise<void>
  onRemoveWebhook: () => void | Promise<void>
  onStatusMappingChange: (mapping: Record<string, string>) => void | Promise<void>
}

const SystemPanel: React.FC<SystemPanelProps> = ({
  isWorking,
  webhookIds,
  webhookUrl,
  webhookError,
  statusMapping,
  onSyncWebhooks,
  onRegisterWebhook,
  onRemoveWebhook,
  onStatusMappingChange,
}) => {
  const hasWebhooks = Object.keys(webhookIds ?? {}).length > 0

  const [localMapping, setLocalMapping] = React.useState<Record<string, string>>(statusMapping ?? {})
  const [saved, setSaved] = React.useState(false)

  React.useEffect(() => {
    setLocalMapping(statusMapping ?? {})
  }, [statusMapping])

  const handleSelect = (state: string, value: string) => {
    setLocalMapping(prev => ({ ...prev, [state]: value }))
  }

  const handleSave = () => {
    onStatusMappingChange(localMapping)
    setSaved(true)
    setTimeout(() => setSaved(false), 2500)
  }

  return (
    <Panel title={t('system.title')}>
      <ul className="tr-wc-settingsList">
        <li>
          <h4 className="tr-wc-switchLabel">{t('system.webhooks')}</h4>
          {hasWebhooks ? (
            <p style={{ margin: '4px 0 8px' }}>
              {t('system.webhooksRegistered')} {Object.keys(webhookIds).map(k => k === 'onStateUpdate' ? t('system.statusUpdates') : k === 'onCancellation' ? t('system.cancellationUpdates') : k).join(', ')}
            </p>
          ) : (
            <p style={{ margin: '4px 0 8px' }}>{t('system.noWebhooks')}</p>
          )}
          {webhookUrl && (
            <p style={{ margin: '4px 0 8px', fontSize: '11px', wordBreak: 'break-all', color: '#666' }}>
              {t('system.webhookUrl')} <code>{webhookUrl}</code>
            </p>
          )}
          {webhookError && (
            <p style={{ margin: '4px 0 8px', color: '#c00', fontSize: '12px' }}>
              {t('system.webhookError')} {webhookError}
            </p>
          )}
          <span style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
            {hasWebhooks ? (
              <Button color="white" size="small" disabled={isWorking} onClick={onRemoveWebhook}>
                {t('system.removeWebhook')}
              </Button>
            ) : (
              <Button color="green" size="small" disabled={isWorking} onClick={onRegisterWebhook}>
                {t('system.registerWebhook')}
              </Button>
            )}
            <Button color="white" size="small" disabled={isWorking} onClick={onSyncWebhooks}>
              {t('system.checkWebhooks')}
            </Button>
          </span>
        </li>

        <li>
          <h4 className="tr-wc-switchLabel">{t('system.statusMapping')}</h4>
          <p style={{ margin: '4px 0 12px', color: '#555', fontSize: '12px' }}>
            {t('system.statusMappingDesc')}
          </p>
          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
            <tbody>
              {TRUNKRS_STATES.map(state => {
                const builtinDefault = DEFAULT_STATUS_MAP[state]
                const defaultLabel = builtinDefault
                  ? `${t('system.statusMappingDefault')} (${builtinDefault})`
                  : `${t('system.statusMappingDefault')} (${t('system.statusMappingNoAction')})`
                return (
                  <tr key={state} style={{ borderBottom: '1px solid #f0f0f0' }}>
                    <td style={{ padding: '6px 8px 6px 0', width: '60%', fontFamily: 'monospace', fontSize: '11px', color: '#333' }}>
                      {state}
                    </td>
                    <td style={{ padding: '4px 0' }}>
                      <select
                        value={localMapping[state] ?? ''}
                        onChange={e => handleSelect(state, e.target.value)}
                        style={{ width: '100%', fontSize: '12px' }}
                      >
                        <option value="">{defaultLabel}</option>
                        {WC_STATUSES.map(s => (
                          <option key={s} value={s}>{s}</option>
                        ))}
                        <option value="none">{t('system.statusMappingDisable')}</option>
                      </select>
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
          <div style={{ marginTop: '12px', display: 'flex', alignItems: 'center', gap: '12px' }}>
            <Button color="green" size="small" disabled={isWorking || saved} onClick={handleSave}>
              {t('system.statusMappingSave')}
            </Button>
            {saved && (
              <span style={{ fontSize: '13px', color: '#2a9d2a', fontWeight: 500 }}>
                ✓ {t('system.statusMappingSaved')}
              </span>
            )}
          </div>
        </li>
      </ul>
    </Panel>
  )
}

export default SystemPanel
