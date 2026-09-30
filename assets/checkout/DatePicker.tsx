import { createElement, useState, useEffect } from '@wordpress/element'
import clsx from 'clsx'
import { t } from '../shared/i18n'

interface Timeslot {
  id: number
  date: string
  deliveryWindowStart: string
  deliveryWindowEnd: string
  cutOffTime: string
  cutOffFormatted: string
}

interface DatePickerProps {
  timeslotsUrl: string
  nonce: string
  country: string
  onSelect: (date: string, timeslotId: number) => void
}

function getBcp47(): string {
  const map: Record<string, string> = { nl: 'nl-NL', en: 'en-GB', de: 'de-DE', fr: 'fr-FR' }
  // eslint-disable-next-line @typescript-eslint/ban-ts-comment
  // @ts-ignore
  const lang = (typeof trunkrsCheckout !== 'undefined' ? trunkrsCheckout.locale : 'nl_NL').split('_')[0]
  return map[lang] ?? 'nl-NL'
}

// Deliveries happen in NL/BE, so always show Amsterdam time, whatever the
// shopper's browser timezone is (travel, VPN).
const DELIVERY_TIMEZONE = 'Europe/Amsterdam'

function formatDate(dateStr: string): string {
  // `dateStr` is a plain Y-m-d, which Date parses as UTC midnight: format it
  // in UTC so negative-offset browsers do not show the previous day.
  return new Date(dateStr).toLocaleDateString(getBcp47(), {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
  })
}

function formatWindow(start: string, end: string): string {
  const fmt = (s: string) =>
    new Date(s).toLocaleTimeString(getBcp47(), {
      hour: '2-digit',
      minute: '2-digit',
      timeZone: DELIVERY_TIMEZONE,
    })
  return `${fmt(start)} – ${fmt(end)}`
}

const DatePicker = ({ timeslotsUrl, nonce, country, onSelect }: DatePickerProps) => {
  const [timeslots, setTimeslots] = useState<Timeslot[]>([])
  const [selectedId, setSelectedId] = useState<number | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(false)

  useEffect(() => {
    setLoading(true)
    setError(false)

    const url = new URL(timeslotsUrl)
    url.searchParams.set('country', country)

    fetch(url.toString(), { headers: { 'X-WP-Nonce': nonce } })
      .then((r) => {
        if (!r.ok) throw new Error('Request failed')
        return r.json()
      })
      .then((data: Timeslot[]) => {
        setTimeslots(data)
        setLoading(false)
      })
      .catch(() => {
        setError(true)
        setLoading(false)
      })
  }, [country])

  const handleSelect = (slot: Timeslot) => {
    setSelectedId(slot.id)
    onSelect(slot.date, slot.id)
  }

  if (loading) {
    return (
      <div className="trunkrs-datepicker trunkrs-datepicker--loading">
        <span className="trunkrs-datepicker__spinner" aria-hidden="true" />
        <span>{t('datepicker.loading')}</span>
      </div>
    )
  }

  if (error || timeslots.length === 0) return null

  return (
    <div className="trunkrs-datepicker" role="group" aria-label={t('datepicker.chooseDate')}>
      <p className="trunkrs-datepicker__label">{t('datepicker.chooseDate')}</p>
      <div className="trunkrs-datepicker__options">
        {timeslots.map((slot) => (
          <button
            key={slot.id}
            type="button"
            className={clsx('trunkrs-datepicker__option', {
              'trunkrs-datepicker__option--selected': selectedId === slot.id,
            })}
            onClick={() => handleSelect(slot)}
            aria-pressed={selectedId === slot.id}
          >
            <span className="trunkrs-datepicker__date">{formatDate(slot.date)}</span>
            <span className="trunkrs-datepicker__window">
              {formatWindow(slot.deliveryWindowStart, slot.deliveryWindowEnd)}
            </span>
            <span className="trunkrs-datepicker__cutoff">
              {t('datepicker.orderBefore')} {slot.cutOffFormatted}
            </span>
          </button>
        ))}
      </div>
    </div>
  )
}

export default DatePicker
