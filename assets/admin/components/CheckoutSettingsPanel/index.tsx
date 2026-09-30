import React from 'react'
import Axios from 'axios'

import Switch from '../Switch'
import Button from '../Button'
import Panel from '../Panel'
import { t } from '../../../shared/i18n'
import { DaySchedule, DayScheduleEntry, PricingBracket } from '../../providers/Config'

const ISO_DAYS: Array<{ iso: string; labelKey: string }> = [
  { iso: '1', labelKey: 'delivery.dayMon' },
  { iso: '2', labelKey: 'delivery.dayTue' },
  { iso: '3', labelKey: 'delivery.dayWed' },
  { iso: '4', labelKey: 'delivery.dayThu' },
  { iso: '5', labelKey: 'delivery.dayFri' },
  { iso: '6', labelKey: 'delivery.daySat' },
  { iso: '7', labelKey: 'delivery.daySun' },
]

interface CheckoutSettingsPanelProps {
  timeslotsUrl: string
  cutoffTimeOverride: string
  maxDaysAhead: number
  isNativeDatepickerEnabled: boolean
  showInCart: boolean
  autoSelectTrunkrs: boolean
  checkoutText: string
  daySchedule: DaySchedule
  onCutoffTimeOverrideChanged: (value: string) => void | Promise<void>
  onMaxDaysAheadChanged: (value: number) => void | Promise<void>
  onNativeDatepickerChanged: () => void | Promise<void>
  onShowInCartChanged: () => void | Promise<void>
  onAutoSelectChanged: () => void | Promise<void>
  onCheckoutTextChanged: (value: string) => void | Promise<void>
  onDayScheduleChanged: (schedule: DaySchedule) => void | Promise<void>
  onGetPricingBrackets: () => Promise<PricingBracket[]>
  onClearRateCache: () => void | Promise<void>
}

const CheckoutSettingsPanel: React.FC<CheckoutSettingsPanelProps> = ({
  timeslotsUrl,
  cutoffTimeOverride,
  maxDaysAhead,
  isNativeDatepickerEnabled,
  showInCart,
  autoSelectTrunkrs,
  checkoutText,
  daySchedule,
  onCutoffTimeOverrideChanged,
  onMaxDaysAheadChanged,
  onNativeDatepickerChanged,
  onShowInCartChanged,
  onAutoSelectChanged,
  onCheckoutTextChanged,
  onDayScheduleChanged,
  onGetPricingBrackets,
  onClearRateCache,
}) => {
  const [apiCutoffTime, setApiCutoffTime] = React.useState<string>('')
  const [cutoffError, setCutoffError] = React.useState<string | null>(null)
  const [cacheCleared, setCacheCleared] = React.useState(false)
  const [brackets, setBrackets] = React.useState<PricingBracket[] | null>(null)
  const [localSchedule, setLocalSchedule] = React.useState<DaySchedule>(() => daySchedule ?? {})
  const [scheduleSaved, setScheduleSaved] = React.useState(false)

  React.useEffect(() => {
    onGetPricingBrackets().then(setBrackets).catch(() => setBrackets([]))
  }, [])

  const handleScheduleFieldChange = (iso: string, field: keyof DayScheduleEntry, value: string) => {
    const existing = localSchedule[iso] ?? { orderDay: '', cutoffTime: '', deliveryDay: '' }
    const updated = { ...existing, [field]: value }
    setLocalSchedule({ ...localSchedule, [iso]: updated })
  }

  const handleScheduleSave = async () => {
    // Strip entries where cutoffTime is empty (they revert to portal default).
    const clean: DaySchedule = {}
    Object.entries(localSchedule).forEach(([day, entry]) => {
      if (entry && entry.cutoffTime.trim()) {
        clean[day] = entry
      }
    })
    await onDayScheduleChanged(clean)
    setScheduleSaved(true)
    setTimeout(() => setScheduleSaved(false), 2500)
  }

  const handleClearCache = async () => {
    await onClearRateCache()
    setCacheCleared(true)
    setTimeout(() => setCacheCleared(false), 2500)
    onGetPricingBrackets().then(setBrackets).catch(() => setBrackets([]))
  }

  React.useEffect(() => {
    if (!timeslotsUrl) return
    Axios.get<{ cutOffFormatted: string }[]>(`${timeslotsUrl}?all=1`)
      .then(({ data }) => {
        const times = data.map((s) => s.cutOffFormatted).filter(Boolean).sort()
        if (times.length > 0) {
          const cutoff = times[0]
          setApiCutoffTime(cutoff)
          if (cutoffTimeOverride && cutoffTimeOverride >= cutoff) {
            setCutoffError(`${t('delivery.cutoffError')} (${cutoff}).`)
          }
        }
      })
      .catch((err) => console.error('[Trunkrs] timeslots fetch failed:', err))
  }, [timeslotsUrl])

  const handleCutoffChange = React.useCallback((value: string) => {
    if (apiCutoffTime && value && value >= apiCutoffTime) {
      setCutoffError(`${t('delivery.cutoffError')} (${apiCutoffTime}).`)
      return
    }
    setCutoffError(null)
    onCutoffTimeOverrideChanged(value)
  }, [apiCutoffTime, onCutoffTimeOverrideChanged])

  return (
    <Panel title={t('checkout.title')} description={t('checkout.panelDesc')}>
      <ul className="tr-wc-settingsList">
        <li>
          <label className="tr-wc-selectLabel">
            <h4>{t('delivery.cutoff')}</h4>
            <p className="tr-wc-description">
              {t('delivery.cutoffDesc')}{apiCutoffTime ? ` (${t('delivery.cutoffDescTrunkrs')} ${apiCutoffTime})` : ''}.
            </p>
            <input
              type="time"
              className="tr-wc-numberInput"
              value={cutoffTimeOverride}
              max={apiCutoffTime || undefined}
              onChange={(e) => handleCutoffChange(e.target.value)}
            />
            {cutoffError && (
              <p style={{ margin: '4px 0 0', fontSize: '11px', color: '#c00' }}>
                {cutoffError}
              </p>
            )}
          </label>
        </li>

        <li>
          <label className="tr-wc-selectLabel">
            <h4>{t('delivery.maxDaysAhead')}</h4>
            <p className="tr-wc-description">{t('delivery.maxDaysAheadDesc')}</p>
            <input
              type="number"
              className="tr-wc-numberInput"
              min={0}
              value={maxDaysAhead}
              onChange={(e) => onMaxDaysAheadChanged(Number(e.target.value))}
            />
          </label>
        </li>

        <li>
          <Switch checked={isNativeDatepickerEnabled} onChange={onNativeDatepickerChanged}>
            <h4 className="tr-wc-switchLabel">{t('delivery.showDatepicker')}</h4>
          </Switch>
        </li>

        <li>
          <Switch checked={showInCart} onChange={onShowInCartChanged}>
            <h4 className="tr-wc-switchLabel">{t('delivery.showInCart')}</h4>
          </Switch>
        </li>

        <li>
          <Switch checked={autoSelectTrunkrs} onChange={onAutoSelectChanged}>
            <h4 className="tr-wc-switchLabel">{t('delivery.autoSelect')}</h4>
          </Switch>
          <p className="tr-wc-description">{t('delivery.autoSelectDesc')}</p>
        </li>

        <li>
          <label className="tr-wc-selectLabel">
            <h4>{t('delivery.checkoutText')}</h4>
            <p className="tr-wc-description">{t('delivery.checkoutTextDesc')}</p>
            <input
              type="text"
              className="tr-wc-numberInput"
              style={{ width: '100%', maxWidth: '480px' }}
              value={checkoutText}
              placeholder={t('delivery.checkoutTextPlaceholder')}
              onChange={(e) => onCheckoutTextChanged(e.target.value)}
            />
          </label>
        </li>
        <li>
          <h4>{t('delivery.dayScheduleTitle')}</h4>
          <p className="tr-wc-description" style={{ marginBottom: '10px' }}>{t('delivery.dayScheduleDesc')}</p>
          <table style={{ borderCollapse: 'collapse', fontSize: '12px', width: '100%', maxWidth: '600px' }}>
            <thead>
              <tr>
                <th style={{ textAlign: 'left', padding: '4px 12px 4px 0', color: '#555', fontWeight: 600, borderBottom: '1px solid #e0e0e0', width: '90px' }}></th>
                <th style={{ textAlign: 'left', padding: '4px 12px 4px 0', color: '#555', fontWeight: 600, borderBottom: '1px solid #e0e0e0' }}>{t('delivery.dayScheduleOrderDay')}</th>
                <th style={{ textAlign: 'left', padding: '4px 12px 4px 0', color: '#555', fontWeight: 600, borderBottom: '1px solid #e0e0e0', width: '90px' }}>{t('delivery.dayScheduleCutoff')}</th>
                <th style={{ textAlign: 'left', padding: '4px 0', color: '#555', fontWeight: 600, borderBottom: '1px solid #e0e0e0' }}>{t('delivery.dayScheduleDeliveryDay')}</th>
              </tr>
            </thead>
            <tbody>
              {ISO_DAYS.map(({ iso, labelKey }) => {
                const entry = localSchedule[iso] ?? { orderDay: '', cutoffTime: '', deliveryDay: '' }
                return (
                  <tr key={iso} style={{ borderBottom: '1px solid #f5f5f5' }}>
                    <td style={{ padding: '5px 12px 5px 0', color: '#444', fontWeight: 500 }}>{t(labelKey)}</td>
                    <td style={{ padding: '4px 12px 4px 0' }}>
                      <input
                        type="text"
                        value={entry.orderDay}
                        placeholder="-"
                        style={{ width: '100%', padding: '3px 6px', fontSize: '12px', border: '1px solid #ddd', borderRadius: '3px' }}
                        onChange={(e) => handleScheduleFieldChange(iso, 'orderDay', e.target.value)}
                      />
                    </td>
                    <td style={{ padding: '4px 12px 4px 0' }}>
                      <input
                        type="time"
                        value={entry.cutoffTime}
                        style={{ width: '100%', padding: '3px 6px', fontSize: '12px', border: '1px solid #ddd', borderRadius: '3px' }}
                        onChange={(e) => handleScheduleFieldChange(iso, 'cutoffTime', e.target.value)}
                      />
                    </td>
                    <td style={{ padding: '4px 0' }}>
                      <input
                        type="text"
                        value={entry.deliveryDay}
                        placeholder="-"
                        style={{ width: '100%', padding: '3px 6px', fontSize: '12px', border: '1px solid #ddd', borderRadius: '3px' }}
                        onChange={(e) => handleScheduleFieldChange(iso, 'deliveryDay', e.target.value)}
                      />
                    </td>
                  </tr>
                )
              })}
            </tbody>
          </table>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginTop: '10px' }}>
            <Button color="white" size="small" onClick={handleScheduleSave}>
              {t('delivery.dayScheduleSave')}
            </Button>
            {scheduleSaved && (
              <span style={{ fontSize: '13px', color: '#2a9d2a', fontWeight: 500 }}>
                ✓ {t('delivery.dayScheduleSaved')}
              </span>
            )}
          </div>
        </li>

        <li>
          <h4 className="tr-wc-switchLabel">{t('system.rateCache')}</h4>
          <p style={{ margin: '4px 0 8px', color: '#555', fontSize: '12px' }}>
            {t('system.rateCacheDesc')}
          </p>
          {brackets === null ? (
            <p style={{ margin: '0 0 8px', fontSize: '12px', color: '#999', fontStyle: 'italic' }}>
              {t('system.bracketsLoading')}
            </p>
          ) : brackets.length === 0 ? (
            <p style={{ margin: '0 0 8px', fontSize: '12px', color: '#999', fontStyle: 'italic' }}>
              {t('system.rateCacheEmpty')}
            </p>
          ) : (
            <div style={{ marginBottom: '8px' }}>
              {(['NL', 'BE'] as const).map((country) => {
                const countryBrackets = brackets.filter((b) => b.country === country)
                if (countryBrackets.length === 0) return null
                const countryLabel = country === 'NL' ? t('system.bracketsNL') : t('system.bracketsBE')
                return (
                  <div key={country} style={{ marginBottom: '10px' }}>
                    <div style={{ fontSize: '11px', fontWeight: 600, color: '#777', textTransform: 'uppercase', letterSpacing: '0.5px', marginBottom: '4px' }}>{countryLabel}</div>
                    <table style={{ borderCollapse: 'collapse', fontSize: '12px' }}>
                      <thead>
                        <tr>
                          <th style={{ textAlign: 'left', padding: '4px 32px 4px 0', color: '#555', fontWeight: 600, borderBottom: '1px solid #e0e0e0' }}>{t('system.bracketOrderValue')}</th>
                          <th style={{ textAlign: 'left', padding: '4px 0', color: '#555', fontWeight: 600, borderBottom: '1px solid #e0e0e0' }}>{t('system.bracketPrice')}</th>
                        </tr>
                      </thead>
                      <tbody>
                        {countryBrackets.map((b, i) => (
                          <tr key={i} style={{ borderBottom: '1px solid #f5f5f5' }}>
                            <td style={{ padding: '5px 32px 5px 0' }}>≥ €{b.orderValue.toFixed(2)}</td>
                            <td style={{ padding: '5px 0' }}>{b.price === 0 ? t('system.bracketFree') : `€${b.price.toFixed(2)}`}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )
              })}
            </div>
          )}
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <Button color="white" size="small" disabled={cacheCleared} onClick={handleClearCache}>
              {t('system.rateCacheClear')}
            </Button>
            {cacheCleared && (
              <span style={{ fontSize: '13px', color: '#2a9d2a', fontWeight: 500 }}>
                ✓ {t('system.rateCacheCleared')}
              </span>
            )}
          </div>
        </li>
      </ul>
    </Panel>
  )
}

export default CheckoutSettingsPanel
