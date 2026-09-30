import React from 'react'

import Switch from '../Switch'
import Panel from '../Panel'
import { Configuration, ServiceLevel } from '../../providers/Config'
import { t } from '../../../shared/i18n'

type CategoryRule = { categoryId: number; serviceLevel: ServiceLevel }

interface ShipmentPanelProps {
  // Service level
  serviceLevel: ServiceLevel
  categoryServiceLevels: CategoryRule[]
  wcCategories: Array<{ id: number; name: string }>
  // Feature codes
  requireProofOfDelivery: boolean
  podMinOrderTotal: number
  podCategoryIds: number[]
  usesSmsFeature: boolean
  smsMinOrderTotal: number
  smsCategoryIds: number[]
  maxDeliveryAttempts: number
  maxTimeOutsideFreezer: number
  requireAgeCheck: boolean
  ageCheckCategoryIds: number[]
  // Callbacks
  onServiceLevelChanged: (level: ServiceLevel) => void | Promise<void>
  onCategoryServiceLevelsChanged: (rules: CategoryRule[]) => void | Promise<void>
  onProofOfDeliveryChanged: () => void | Promise<void>
  onPodMinOrderTotalChanged: (value: number) => void | Promise<void>
  onPodCategoryIdsChanged: (ids: number[]) => void | Promise<void>
  onSmsFeatureChanged: () => void | Promise<void>
  onSmsMinOrderTotalChanged: (value: number) => void | Promise<void>
  onSmsCategoryIdsChanged: (ids: number[]) => void | Promise<void>
  onMaxDeliveryAttemptsChanged: (value: number) => void | Promise<void>
  onMaxTimeOutsideFreezerChanged: (value: number) => void | Promise<void>
  onRequireAgeCheckChanged: () => void | Promise<void>
  onAgeCheckCategoryIdsChanged: (ids: number[]) => void | Promise<void>
}

const SERVICE_LEVELS: { value: ServiceLevel; labelKey: string }[] = [
  { value: 'SAME_DAY',             labelKey: 'delivery.serviceSameDay' },
  { value: 'SAME_DAY_FOOD',        labelKey: 'delivery.serviceFresh' },
  { value: 'SAME_DAY_FROZEN_FOOD', labelKey: 'delivery.serviceFrozen' },
]

const WARN_STYLE: React.CSSProperties = {
  margin: '0 0 8px', fontSize: '12px', color: '#856404',
  background: '#fff3cd', border: '1px solid #ffc107',
  borderRadius: '4px', padding: '6px 10px',
}

const SECTION_DIVIDER: React.CSSProperties = {
  margin: '8px 0 0', borderTop: '1px solid #f0f0f0', paddingTop: '16px',
}

const TH: React.CSSProperties = {
  textAlign: 'left', padding: '4px 8px 4px 0',
  fontSize: '12px', color: '#666', fontWeight: 600,
}

const ShipmentPanel: React.FC<ShipmentPanelProps> = ({
  serviceLevel,
  categoryServiceLevels,
  wcCategories,
  requireProofOfDelivery,
  podMinOrderTotal,
  podCategoryIds,
  usesSmsFeature,
  smsMinOrderTotal,
  smsCategoryIds,
  maxDeliveryAttempts,
  maxTimeOutsideFreezer,
  requireAgeCheck,
  ageCheckCategoryIds,
  onServiceLevelChanged,
  onCategoryServiceLevelsChanged,
  onProofOfDeliveryChanged,
  onPodMinOrderTotalChanged,
  onPodCategoryIdsChanged,
  onSmsFeatureChanged,
  onSmsMinOrderTotalChanged,
  onSmsCategoryIdsChanged,
  onMaxDeliveryAttemptsChanged,
  onMaxTimeOutsideFreezerChanged,
  onRequireAgeCheckChanged,
  onAgeCheckCategoryIdsChanged,
}) => {
  const isFrozen = serviceLevel === 'SAME_DAY_FROZEN_FOOD'
    || categoryServiceLevels.some((r) => r.serviceLevel === 'SAME_DAY_FROZEN_FOOD')

  const [localRules, setLocalRules] = React.useState<CategoryRule[]>(categoryServiceLevels)
  const [rulesDirty, setRulesDirty] = React.useState(false)
  const [localPod, setLocalPod] = React.useState(podMinOrderTotal)
  const [localPodCatIds, setLocalPodCatIds] = React.useState<number[]>(podCategoryIds)
  const [podCatDirty, setPodCatDirty] = React.useState(false)
  const [localSms, setLocalSms] = React.useState(smsMinOrderTotal)
  const [localSmsCatIds, setLocalSmsCatIds] = React.useState<number[]>(smsCategoryIds)
  const [smsCatDirty, setSmsCatDirty] = React.useState(false)
  const [localAgeCheckIds, setLocalAgeCheckIds] = React.useState<number[]>(ageCheckCategoryIds)
  const [ageCheckDirty, setAgeCheckDirty] = React.useState(false)

  const addRule = () => {
    if (wcCategories.length === 0) return
    const next: CategoryRule[] = [
      ...localRules,
      { categoryId: wcCategories[0].id, serviceLevel: 'SAME_DAY' },
    ]
    setLocalRules(next)
    setRulesDirty(true)
  }

  const removeRule = (i: number) => {
    const next = localRules.filter((_, idx) => idx !== i)
    setLocalRules(next)
    setRulesDirty(true)
  }

  const updateRuleCategory = (i: number, value: string) => {
    setLocalRules(localRules.map((r, idx) => idx === i ? { ...r, categoryId: Number(value) } : r))
    setRulesDirty(true)
  }

  const updateRuleLevel = (i: number, value: string) => {
    setLocalRules(localRules.map((r, idx) => idx === i ? { ...r, serviceLevel: value as ServiceLevel } : r))
    setRulesDirty(true)
  }

  const saveRules = async () => {
    await onCategoryServiceLevelsChanged(localRules)
    setRulesDirty(false)
  }

  return (
    <>
    <Panel title={t('delivery.title')} description={t('delivery.panelDesc')}>
      <ul className="tr-wc-settingsList">

        {/* ── Service level ─────────────────────────────── */}
        <li>
          <label className="tr-wc-selectLabel">
            <h4>{t('delivery.serviceLevel')}</h4>
            <p className="tr-wc-description">{t('delivery.serviceLevelDesc')}</p>
            <select
              className="tr-wc-select"
              value={serviceLevel}
              onChange={(e) => onServiceLevelChanged(e.target.value as ServiceLevel)}
            >
              {SERVICE_LEVELS.map((sl) => (
                <option key={sl.value} value={sl.value}>{t(sl.labelKey)}</option>
              ))}
            </select>
          </label>
        </li>

        {/* ── Category exceptions ───────────────────────── */}
        <li>
          <h4>{t('delivery.categoryExceptionsTitle')}</h4>
          <p className="tr-wc-description">{t('delivery.categoryExceptionsDesc')}</p>

          {wcCategories.length === 0 ? (
            <p style={{ fontSize: '12px', color: '#888', marginTop: '8px' }}>
              {t('delivery.categoryNone')}
            </p>
          ) : (
            <>
              {localRules.length > 0 && (
                <table style={{ width: '100%', borderCollapse: 'collapse', margin: '10px 0 8px' }}>
                  <thead>
                    <tr>
                      <th style={TH}>{t('delivery.categoryCol')}</th>
                      <th style={{ ...TH, padding: '4px 8px' }}>{t('delivery.serviceLevelCol')}</th>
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
                  {t('delivery.addCategoryRule')}
                </button>
                {rulesDirty && (
                  <button type="button" className="button button-primary" onClick={saveRules}>
                    {t('delivery.saveCategoryRules')}
                  </button>
                )}
              </div>
            </>
          )}
        </li>

        {/* ── Frozen food (conditional) ─────────────────── */}
        {isFrozen && (
          <>
            <li style={SECTION_DIVIDER}>
              <label className="tr-wc-selectLabel">
                <h4>{t('delivery.maxAttempts')}</h4>
                <select
                  className="tr-wc-select"
                  value={maxDeliveryAttempts}
                  onChange={(e) => onMaxDeliveryAttemptsChanged(Number(e.target.value))}
                >
                  {[1, 2, 3].map((n) => (
                    <option key={n} value={n}>{n}</option>
                  ))}
                </select>
              </label>
              <p className="tr-wc-description" style={{ marginTop: '6px' }}>{t('delivery.maxAttemptsDesc')}</p>
            </li>

            <li>
              <label className="tr-wc-selectLabel">
                <h4>{t('delivery.maxFreezerTime')}</h4>
                <input
                  type="number"
                  className="tr-wc-numberInput"
                  min={10}
                  max={30}
                  value={maxTimeOutsideFreezer}
                  onChange={(e) => onMaxTimeOutsideFreezerChanged(Number(e.target.value))}
                />
              </label>
              <p className="tr-wc-description" style={{ marginTop: '6px' }}>{t('delivery.maxFreezerTimeDesc')}</p>
            </li>
          </>
        )}

      </ul>
    </Panel>

    <Panel title={t('delivery.sectionShipmentFeatures')}>
      <ul className="tr-wc-settingsList">

        {/* ── Cost warning ──────────────────────────────── */}
        <li>
          <p style={WARN_STYLE}>{t('delivery.extraCostWarning')}</p>
        </li>

        {/* ── Proof of Delivery ─────────────────────────── */}
        <li>
          <Switch checked={requireProofOfDelivery} onChange={onProofOfDeliveryChanged}>
            <h4 className="tr-wc-switchLabel">{t('delivery.pod')}</h4>
          </Switch>
          <p className="tr-wc-description" style={{ marginTop: '6px' }}>{t('delivery.podDesc')}</p>
        </li>

        <li>
          <label className="tr-wc-selectLabel">
            <h4>{t('delivery.podThresholdTitle')}</h4>
            <input
              type="number"
              className="tr-wc-numberInput"
              min={0}
              step={1}
              value={localPod}
              onChange={(e) => setLocalPod(Number(e.target.value))}
              onBlur={() => onPodMinOrderTotalChanged(localPod)}
            />
          </label>
          <p className="tr-wc-description">{t('delivery.podThresholdDesc')}</p>
        </li>

        <li>
          <h4>{t('delivery.podCategoriesTitle')}</h4>
          <p className="tr-wc-description">{t('delivery.podCategoriesDesc')}</p>
          {wcCategories.length > 0 && (
            <>
              {localPodCatIds.map((id, i) => (
                <div key={i} style={{ display: 'flex', gap: '8px', marginTop: '6px', alignItems: 'center' }}>
                  <select
                    className="tr-wc-select"
                    value={id}
                    onChange={(e) => {
                      const next = localPodCatIds.map((v, idx) => idx === i ? Number(e.target.value) : v)
                      setLocalPodCatIds(next)
                      setPodCatDirty(true)
                    }}
                  >
                    {wcCategories.map((cat) => (
                      <option key={cat.id} value={cat.id}>{cat.name}</option>
                    ))}
                  </select>
                  <button
                    type="button"
                    className="button button-secondary"
                    onClick={() => {
                      const next = localPodCatIds.filter((_, idx) => idx !== i)
                      setLocalPodCatIds(next)
                      setPodCatDirty(true)
                    }}
                    style={{ padding: '2px 8px', fontSize: '12px', lineHeight: '1.6' }}
                  >
                    ✕
                  </button>
                </div>
              ))}
              <div style={{ display: 'flex', gap: '8px', marginTop: '8px' }}>
                <button
                  type="button"
                  className="button button-secondary"
                  onClick={() => {
                    setLocalPodCatIds([...localPodCatIds, wcCategories[0].id])
                    setPodCatDirty(true)
                  }}
                >
                  {t('delivery.addCategoryTrigger')}
                </button>
                {podCatDirty && (
                  <button
                    type="button"
                    className="button button-primary"
                    onClick={async () => {
                      await onPodCategoryIdsChanged(localPodCatIds)
                      setPodCatDirty(false)
                    }}
                  >
                    {t('delivery.saveCategoryRules')}
                  </button>
                )}
              </div>
            </>
          )}
        </li>

        {/* ── SMS ───────────────────────────────────────── */}
        <li style={SECTION_DIVIDER}>
          <Switch checked={usesSmsFeature} onChange={onSmsFeatureChanged}>
            <h4 className="tr-wc-switchLabel">{t('delivery.sms')}</h4>
          </Switch>
          <p className="tr-wc-description" style={{ marginTop: '6px' }}>{t('delivery.smsDesc')}</p>
        </li>

        <li>
          <label className="tr-wc-selectLabel">
            <h4>{t('delivery.smsThresholdTitle')}</h4>
            <input
              type="number"
              className="tr-wc-numberInput"
              min={0}
              step={1}
              value={localSms}
              onChange={(e) => setLocalSms(Number(e.target.value))}
              onBlur={() => onSmsMinOrderTotalChanged(localSms)}
            />
          </label>
          <p className="tr-wc-description">{t('delivery.smsThresholdDesc')}</p>
        </li>

        <li>
          <h4>{t('delivery.smsCategoriesTitle')}</h4>
          <p className="tr-wc-description">{t('delivery.smsCategoriesDesc')}</p>
          {wcCategories.length > 0 && (
            <>
              {localSmsCatIds.map((id, i) => (
                <div key={i} style={{ display: 'flex', gap: '8px', marginTop: '6px', alignItems: 'center' }}>
                  <select
                    className="tr-wc-select"
                    value={id}
                    onChange={(e) => {
                      const next = localSmsCatIds.map((v, idx) => idx === i ? Number(e.target.value) : v)
                      setLocalSmsCatIds(next)
                      setSmsCatDirty(true)
                    }}
                  >
                    {wcCategories.map((cat) => (
                      <option key={cat.id} value={cat.id}>{cat.name}</option>
                    ))}
                  </select>
                  <button
                    type="button"
                    className="button button-secondary"
                    onClick={() => {
                      const next = localSmsCatIds.filter((_, idx) => idx !== i)
                      setLocalSmsCatIds(next)
                      setSmsCatDirty(true)
                    }}
                    style={{ padding: '2px 8px', fontSize: '12px', lineHeight: '1.6' }}
                  >
                    ✕
                  </button>
                </div>
              ))}
              <div style={{ display: 'flex', gap: '8px', marginTop: '8px' }}>
                <button
                  type="button"
                  className="button button-secondary"
                  onClick={() => {
                    setLocalSmsCatIds([...localSmsCatIds, wcCategories[0].id])
                    setSmsCatDirty(true)
                  }}
                >
                  {t('delivery.addCategoryTrigger')}
                </button>
                {smsCatDirty && (
                  <button
                    type="button"
                    className="button button-primary"
                    onClick={async () => {
                      await onSmsCategoryIdsChanged(localSmsCatIds)
                      setSmsCatDirty(false)
                    }}
                  >
                    {t('delivery.saveCategoryRules')}
                  </button>
                )}
              </div>
            </>
          )}
        </li>

        {/* ── Age check ─────────────────────────────── */}
        <li style={SECTION_DIVIDER}>
          <Switch checked={requireAgeCheck} onChange={onRequireAgeCheckChanged}>
            <h4 className="tr-wc-switchLabel">{t('delivery.ageCheck')}</h4>
          </Switch>
          <p className="tr-wc-description" style={{ marginTop: '6px' }}>{t('delivery.ageCheckDesc')}</p>
        </li>

        <li>
          <h4>{t('delivery.ageCheckCategoriesTitle')}</h4>
          <p className="tr-wc-description">{t('delivery.ageCheckCategoriesDesc')}</p>
          {wcCategories.length === 0 ? (
            <p style={{ fontSize: '12px', color: '#888', marginTop: '8px' }}>
              {t('delivery.categoryNone')}
            </p>
          ) : (
            <>
              {localAgeCheckIds.map((id, i) => (
                <div key={i} style={{ display: 'flex', gap: '8px', marginTop: '6px', alignItems: 'center' }}>
                  <select
                    className="tr-wc-select"
                    value={id}
                    onChange={(e) => {
                      const next = localAgeCheckIds.map((v, idx) => idx === i ? Number(e.target.value) : v)
                      setLocalAgeCheckIds(next)
                      setAgeCheckDirty(true)
                    }}
                  >
                    {wcCategories.map((cat) => (
                      <option key={cat.id} value={cat.id}>{cat.name}</option>
                    ))}
                  </select>
                  <button
                    type="button"
                    className="button button-secondary"
                    onClick={() => {
                      const next = localAgeCheckIds.filter((_, idx) => idx !== i)
                      setLocalAgeCheckIds(next)
                      setAgeCheckDirty(true)
                    }}
                    style={{ padding: '2px 8px', fontSize: '12px', lineHeight: '1.6' }}
                  >
                    ✕
                  </button>
                </div>
              ))}
              <div style={{ display: 'flex', gap: '8px', marginTop: '8px' }}>
                <button
                  type="button"
                  className="button button-secondary"
                  onClick={() => {
                    setLocalAgeCheckIds([...localAgeCheckIds, wcCategories[0].id])
                    setAgeCheckDirty(true)
                  }}
                >
                  {t('delivery.ageCheckAddCategory')}
                </button>
                {ageCheckDirty && (
                  <button
                    type="button"
                    className="button button-primary"
                    onClick={async () => {
                      await onAgeCheckCategoryIdsChanged(localAgeCheckIds)
                      setAgeCheckDirty(false)
                    }}
                  >
                    {t('delivery.saveCategoryRules')}
                  </button>
                )}
              </div>
            </>
          )}
        </li>

      </ul>
    </Panel>
    </>
  )
}

export default ShipmentPanel
