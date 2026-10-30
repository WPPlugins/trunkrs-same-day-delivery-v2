import React from 'react'

import { AuditLogEntry, findAuditLogs } from '../../../providers/Config/helpers'
import useConfig from '../../../providers/Config/useConfig'
import { t } from '../../../../shared/i18n'

import CircularProgress from '../../CircularProgress'
import Modal from '../../Modal'

import LogEntry from './LogEntry'

import './AuditLogModal.scss'

interface AuditLogModalProps {
  open: boolean
  onClose: () => void
}

const AuditLogModal: React.FC<AuditLogModalProps> = ({ open, onClose }) => {
  const { config } = useConfig()
  const [isLoading, setLoading] = React.useState(true)
  const [hasError, setError] = React.useState(false)
  const [logs, setLogs] = React.useState<AuditLogEntry[]>([])

  React.useEffect(() => {
    if (!open) return

    setLoading(true)
    setError(false)

    findAuditLogs(config?.nonce ?? '')
      .then((entries) => setLogs(Array.isArray(entries) ? entries : []))
      .catch(() => {
        setLogs([])
        setError(true)
      })
      .finally(() => setLoading(false))
  }, [open, config?.nonce])

  const renderContent = () => {
    if (isLoading) {
      return (
        <div className="tr-wc-auditLogModal-loading">
          <CircularProgress size={48} thickness={4} />
        </div>
      )
    }

    if (hasError) {
      return <p className="tr-wc-auditLogModal-message">{t('shipping.logsError')}</p>
    }

    if (!logs.length) {
      return <p className="tr-wc-auditLogModal-message">{t('shipping.logsEmpty')}</p>
    }

    return logs.map((entry) => <LogEntry key={`${entry.orderId}-${entry.timestamp}`} {...entry} />)
  }

  return (
    <Modal
      open={open}
      classes={{
        container: 'tr-wc-auditLogModal-container',
        contentPanel: 'tr-wc-auditLogModal-contentPanel',
        content: 'tr-wc-auditLogModal-panel',
      }}
      title={t('shipping.logsTitle')}
      onClose={onClose}
    >
      {renderContent()}
    </Modal>
  )
}

export default AuditLogModal
