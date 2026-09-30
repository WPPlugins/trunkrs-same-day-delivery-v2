import React from 'react'

import Panel from '../Panel'
import { Configuration } from '../../providers/Config'
import { t } from '../../../shared/i18n'

type ServiceLevel = Configuration['defaultServiceLevel']
type CategoryRule = { categoryId: number; serviceLevel: ServiceLevel }

interface ShipmentRulesPanelProps {
  categoryServiceLevels: CategoryRule[]
  podMinOrderTotal: number
  wcCategories: Array<{ id: number; name: string }>
  onCategoryServiceLevelsChanged: (rules: CategoryRule[]) => void | Promise<void>
  onPodMinOrderTotalChanged: (value: number) => void | Promise<void>
}

const SERVICE_LEVELS: { value: ServiceLevel; labelKey: string }[] = [
  { value: 'SAME_DAY',             labelKey: 'delivery.serviceSameDay' },
  { value: 'SAME_DAY_FOOD',        labelKey: 'delivery.serviceFresh' },
  { value: 'SAME_DAY_FROZEN_FOOD', labelKey: 'delivery.serviceFrozen' },
]

const TH_STYLE: React.CSSProperties = {
  textAlign: 'left', padding: '4px 8px 4px 0', fontSize: '12px', color: '#666', fontWeight: 600,
}

const ShipmentRulesPanel: React.FC<ShipmentRulesPanelProps> = ({
  categoryServiceLevels,
  podMinOrderTotal,
  wcCategories,
  onCategoryServiceLevelsChanged,
  onPodMinOrderTotalChanged,
}) => {
  const [localRules, setLocalRules] = React.useState<CategoryRule[]>(categoryServiceLevels)
  const [dirty, setDirty] = React.useState(false)
  const [localPod, setLocalPod] = React.useState(podMinOrderTotal)

  const addRule = () => {
    if (wcCategories.length === 0) return
    const next: CategoryRule[] = [
      ...localRules,
      { categoryId: wcCategories[0].id, serviceLevel: 'SAME_DAY' },
    ]
    setLocalRules(next)
    setDirty(true)
  }

  const removeRule = (index: number) => {
    const next = localRules.filter((_, i) => i !== index)
    setLocalRules(next)
    setDirty(true)
  }

  const updateRuleCategory = (index: number, value: string) => {
    const next = localRules.map((r, i) =>
      i === index ? { ...r, categoryId: Number(value) } : r,
    )
    setLocalRules(next)
    setDirty(true)
  }

  const updateRuleLevel = (index: number, value: string) => {
    const next = localRules.map((r, i) =>
      i === index ? { ...r, serviceLevel: value as ServiceLevel } : r,
    )
    setLocalRules(next)
    setDirty(true)
  }

  const save = async () => {
    await onCategoryServiceLevelsChanged(localRules)
    setDirty(false)
  }

  const handlePodBlur = () => {
    onPodMinOrderTotalChanged(localPod)
  }

  return (
    <Panel title={t('shipmentRules.title')}>
      <ul className="tr-wc-settingsList">
        <li>
          <h4>{t('shipmentRules.categoryTitle')}</h4>
          <p style={{ fontSize: '12px', color: '#666', margin: '4px 0 8px' }}>
            {t('shipmentRules.categoryDesc')}
          </p>

          {wcCategories.length === 0 ? (
            <p style={{ fontSize: '12px', color: '#888' }}>{t('shipmentRules.noCategories')}</p>
          ) : (
            <>
              {localRules.length > 0 && (
                <table style={{ width: '100%', borderCollapse: 'collapse', marginBottom: '8px' }}>
                  <thead>
                    <tr>
                      <th style={TH_STYLE}>{t('shipmentRules.categoryCol')}</th>
                      <th style={{ ...TH_STYLE, padding: '4px 8px' }}>{t('shipmentRules.serviceLevelCol')}</th>
                      <th />
                    </tr>
                  </thead>
                  <tbody>
                    {localRules.map((rule, i) => (
                      <tr key={i}>
                        <td style={{ padding: '4px 8px 4px 0' }}>
                          <select
                            className="tr-wc-select"
                            value={rule.categoryId}
                            onChange={(e) => updateRuleCategory(i, e.target.value)}
                          >
                            {wcCategories.map((cat) => (
                              <option key={cat.id} value={cat.id}>{cat.name}</option>
                            ))}
                          </select>
                        </td>
                        <td style={{ padding: '4px 8px' }}>
                          <select
                            className="tr-wc-select"
                            value={rule.serviceLevel}
                            onChange={(e) => updateRuleLevel(i, e.target.value)}
                          >
                            {SERVICE_LEVELS.map((sl) => (
                              <option key={sl.value} value={sl.value}>{t(sl.labelKey)}</option>
                            ))}
                          </select>
                        </td>
                        <td style={{ padding: '4px 0 4px 4px' }}>
                          <button
                            type="button"
                            className="button button-secondary"
                            onClick={() => removeRule(i)}
                            style={{ padding: '2px 8px', fontSize: '12px', lineHeight: '1.6' }}
                          >
                            ✕
                          </button>
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              )}

              <div style={{ display: 'flex', gap: '8px', marginTop: '4px' }}>
                <button type="button" className="button button-secondary" onClick={addRule}>
                  {t('shipmentRules.addRule')}
                </button>
                {dirty && (
                  <button type="button" className="button button-primary" onClick={save}>
                    {t('shipmentRules.saveRules')}
                  </button>
                )}
              </div>
            </>
          )}
        </li>

        <li>
          <label className="tr-wc-selectLabel">
            <h4>{t('shipmentRules.podThresholdTitle')}</h4>
            <input
              type="number"
              className="tr-wc-numberInput"
              min={0}
              step={1}
              value={localPod}
              onChange={(e) => setLocalPod(Number(e.target.value))}
              onBlur={handlePodBlur}
            />
          </label>
          <p style={{ margin: '4px 0 0', fontSize: '12px', color: '#666' }}>
            {t('shipmentRules.podThresholdDesc')}
          </p>
        </li>
      </ul>
    </Panel>
  )
}

export default ShipmentRulesPanel
