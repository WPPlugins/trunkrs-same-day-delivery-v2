import React from 'react'

import Filter from '../vectors/Filter'
import Book from '../vectors/Book'

import Switch from '../Switch'
import Panel from '../Panel'
import Button from '../Button'
import { t } from '../../../shared/i18n'

import RulesModal, { RuleModel } from './RulesModal'

import './AdvancedCheckout.scss'
import AuditLogModal from './AuditLogModal'

interface AdvancedCheckoutProps {
  isLoading: boolean
  rules: RuleModel[]
  isSubRenewalsEnabled: boolean
  isOrderNumberReferenceEnabled: boolean
  allOrdersAreTrunkrs: boolean
  isOrderFiltersEnabled: boolean
  onAllOrdersAreTrunkrs: () => void | Promise<void>
  onSaveRules: (rules: RuleModel[]) => void | Promise<void>
  onEnableOrderRules: () => void | Promise<void>
  onIsSubRenewalsEnabled: () => void | Promise<void>
  onIsOrderNumberReferenceEnabled: () => void | Promise<void>
}

const AdvancedCheckout: React.FC<AdvancedCheckoutProps> = ({
  isLoading,
  rules,
  isSubRenewalsEnabled,
  isOrderNumberReferenceEnabled,
  allOrdersAreTrunkrs,
  isOrderFiltersEnabled,
  onAllOrdersAreTrunkrs,
  onEnableOrderRules,
  onSaveRules,
  onIsSubRenewalsEnabled,
  onIsOrderNumberReferenceEnabled,
}) => {
  const [isRulesOpen, setRulesOpen] = React.useState(false)
  const [isLogsOpen, setLogsOpen] = React.useState(false)

  const handleToggleRules = React.useCallback(() => {
    setRulesOpen((current) => !current)
  }, [])

  const handleToggleLogs = React.useCallback(() => {
    setLogsOpen((current) => !current)
  }, [])

  return (
    <>
      <Panel title={t('shipping.title')} description={t('shipping.panelDesc')}>
        <ul className="tr-wc-settingsList">
          <li>
            <Switch
              checked={isSubRenewalsEnabled}
              onChange={onIsSubRenewalsEnabled}
            >
              <h4 className="tr-wc-switchLabel">
                {t('shipping.subRenewals')}
              </h4>
            </Switch>
          </li>

          <li>
            <Switch
              checked={isOrderNumberReferenceEnabled}
              onChange={onIsOrderNumberReferenceEnabled}
            >
              <h4 className="tr-wc-switchLabel">
                {t('shipping.orderNumberReference')}
              </h4>
            </Switch>
            <p className="tr-wc-description" style={{ marginTop: '6px' }}>
              {t('shipping.orderNumberReferenceDesc')}
            </p>
          </li>

          {/* The two selection modes exclude each other, but a switch that is on stays
              clickable so a conflicting state (e.g. copied from v1) can always be undone. */}
          <li>
            <Switch
              disabled={isOrderFiltersEnabled && !allOrdersAreTrunkrs}
              checked={allOrdersAreTrunkrs}
              onChange={onAllOrdersAreTrunkrs}
            >
              <h4 className="tr-wc-switchLabel">
                {t('shipping.allOrders')}
              </h4>
            </Switch>
          </li>

          <li>
            <Switch
              disabled={allOrdersAreTrunkrs && !isOrderFiltersEnabled}
              checked={isOrderFiltersEnabled}
              onChange={onEnableOrderRules}
            >
              <h4 className="tr-wc-switchLabel">
                {t('shipping.orderFilters')}
              </h4>
            </Switch>
          </li>

          <li className="tr-wc-ruleBtn-group">
            <Button
              color="white"
              size="small"
              className="tr-wc-ruleBtn"
              disabled={!isOrderFiltersEnabled}
              onClick={handleToggleRules}
            >
              <Filter className="tr-wc-buttonVector" />
              {t('shipping.rulesBtn')}
            </Button>

            <Button
              color="white"
              size="small"
              disabled={!isOrderFiltersEnabled}
              onClick={handleToggleLogs}
            >
              <Book className="tr-wc-buttonVector" />
              {t('shipping.logsBtn')}
            </Button>
          </li>
        </ul>
      </Panel>

      <RulesModal
        isLoading={isLoading}
        open={isRulesOpen}
        rules={rules}
        onClose={handleToggleRules}
        onSaveRules={onSaveRules}
      />

      <AuditLogModal open={isLogsOpen} onClose={handleToggleLogs} />
    </>
  )
}

export default AdvancedCheckout
