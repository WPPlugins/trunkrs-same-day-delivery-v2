import React from 'react'
import clsx from 'clsx'

import useConfig from '../../providers/Config/useConfig'
import { t } from '../../../shared/i18n'

import { LoginResult } from '../ConnectButton'
import TrunkrsFull from '../../../shared/components/vectors/TrunkrsFull'
import CenteredContainer from '../CenteredContainer'

import ConnectionPanel from '../ConnectionPanel'
import DetailsPanel from '../DetailsPanel'
import CheckoutPanel from '../CheckoutPanel'
import AdvancedCheckout from '../AdvancedCheckout'
import { RuleModel } from '../AdvancedCheckout/RulesModal'
import ShipmentPanel from '../ShipmentPanel'
import CheckoutSettingsPanel from '../CheckoutSettingsPanel'
import SystemPanel from '../SystemPanel'

import { fromOrderRuleString, toOrderRuleString } from './helpers'
import './AppContainer.scss'

type Tab = 'checkout' | 'shipment' | 'advanced' | 'system'

const AppContainer: React.FC = () => {
  const {
    isWorking,
    webhookError,
    connectionError,
    config,
    prepareConfig,
    updateUseBigText,
    updateIsDarkLogo,
    updateCartDarkLogo,
    updateCheckoutDarkLogo,
    updateCartTextColor,
    updateCheckoutTextColor,
    updateTntLinks,
    updateTntActions,
    updateAllOrdersAreTrunkrs,
    updateUseOrderRules,
    updateOrderRules,
    updateIsSubRenewalsEnabled,
    updateIsOrderNumberReferenceEnabled,
    updateNativeDatepicker,
    updateShowInCart,
    updateOrderValueAfterDiscount,
    updatePortalPriceInclVat,
    updateAutoSelect,
    updateServiceLevel,
    updateProofOfDelivery,
    updateRequireAgeCheck,
    updateAgeCheckCategoryIds,
    updateSmsFeature,
    updateMaxDeliveryAttempts,
    updateMaxTimeOutsideFreezer,
    updateCutoffTimeOverride,
    updateMaxDaysAhead,
    updateCheckoutText,
    updateDaySchedule,
    updateStatusMapping,
    updateCategoryServiceLevels,
    updatePodMinOrderTotal,
    updatePodCategoryIds,
    updateSmsMinOrderTotal,
    updateSmsCategoryIds,
    getPricingBrackets,
    clearRateCache,
    syncWebhooks,
    registerWebhook,
    removeWebhook,
    disconnect,
  } = useConfig()

  const [isWorkingRules, setWorkingRules] = React.useState(false)
  const [activeTab, setActiveTab] = React.useState<Tab>('checkout')

  const handleLoginDone = React.useCallback(
    async (result: LoginResult): Promise<void> =>
      prepareConfig(result.accessToken, result.organizationId, result.portalBaseUrl, result.portalApiBaseUrl, result.portalFrontendUrl),
    [prepareConfig],
  )

  const handleSaveRules = React.useCallback(
    async (rules: RuleModel[]) => {
      try {
        setWorkingRules(true)
        await updateOrderRules(toOrderRuleString(rules))
      } finally {
        setWorkingRules(false)
      }
    },
    [updateOrderRules],
  )

  const parsedRules = React.useMemo(
    () => fromOrderRuleString(config?.orderRules),
    [config?.orderRules],
  )

  return (
    <CenteredContainer>
      <TrunkrsFull className="tr-wc-trunkrsFull" />

      {!config?.isConfigured ? (
        <ConnectionPanel loading={isWorking} error={connectionError} onLoginDone={handleLoginDone} />
      ) : (
        <div className="tr-wc-tabsWrapper">
          <DetailsPanel
            integrationId={config.details?.integrationId}
            organizationId={config.details?.organizationId}
            organizationName={config.details?.organizationName}
            portalFrontendUrl={config.details?.portalFrontendUrl}
            isWorking={isWorking}
            onDisconnect={disconnect}
          />

          <div className="tr-wc-tabBar">
            {(['checkout', 'shipment', 'advanced', 'system'] as Tab[]).map((tab) => (
              <button
                key={tab}
                className={clsx('tr-wc-tab', activeTab === tab && 'tr-wc-tab--active')}
                onClick={() => setActiveTab(tab)}
              >
                {t(`tabs.${tab}`)}
              </button>
            ))}
          </div>

          <div className="tr-wc-tabContent">
            {activeTab === 'checkout' && (
              <>
                <CheckoutPanel
                  useBigText={config.isBigTextEnabled}
                  darkLogo={config.isDarkLogo}
                  cartUseDarkLogo={config.cartUseDarkLogo}
                  checkoutUseDarkLogo={config.checkoutUseDarkLogo}
                  cartTextColor={config.cartTextColor}
                  checkoutTextColor={config.checkoutTextColor}
                  tntEmailLinks={config.isEmailLinksEnabled}
                  tntAccountActions={config.isAccountTrackTraceEnabled}
                  onUseBigTextChanged={updateUseBigText}
                  onDarkLogoChanged={updateIsDarkLogo}
                  onCartDarkLogoChanged={updateCartDarkLogo}
                  onCheckoutDarkLogoChanged={updateCheckoutDarkLogo}
                  onCartTextColorSaved={updateCartTextColor}
                  onCheckoutTextColorSaved={updateCheckoutTextColor}
                  onTntEmailLinksChanged={updateTntLinks}
                  onTntAccountActionsChanged={updateTntActions}
                />
                <CheckoutSettingsPanel
                  timeslotsUrl={config.timeslotsUrl}
                  cutoffTimeOverride={config.cutoffTimeOverride}
                  maxDaysAhead={config.maxDaysAhead}
                  isNativeDatepickerEnabled={config.isNativeDatepickerEnabled}
                  showInCart={config.showInCart ?? true}
                  orderValueAfterDiscount={config.orderValueAfterDiscount ?? true}
                  portalPriceInclVat={config.portalPriceInclVat ?? false}
                  autoSelectTrunkrs={config.autoSelectTrunkrs ?? false}
                  checkoutText={config.checkoutText}
                  daySchedule={config.daySchedule ?? {}}
                  onCutoffTimeOverrideChanged={updateCutoffTimeOverride}
                  onMaxDaysAheadChanged={updateMaxDaysAhead}
                  onNativeDatepickerChanged={updateNativeDatepicker}
                  onShowInCartChanged={updateShowInCart}
                  onOrderValueAfterDiscountChanged={updateOrderValueAfterDiscount}
                  onPortalPriceInclVatChanged={updatePortalPriceInclVat}
                  onAutoSelectChanged={updateAutoSelect}
                  onCheckoutTextChanged={updateCheckoutText}
                  onDayScheduleChanged={updateDaySchedule}
                  onGetPricingBrackets={getPricingBrackets}
                  onClearRateCache={clearRateCache}
                />
              </>
            )}

            {activeTab === 'shipment' && (
              <ShipmentPanel
                serviceLevel={config.defaultServiceLevel}
                categoryServiceLevels={config.categoryServiceLevels ?? []}
                wcCategories={config.wcCategories ?? []}
                requireProofOfDelivery={config.requireProofOfDelivery}
                podMinOrderTotal={config.podMinOrderTotal ?? 0}
                podCategoryIds={config.podCategoryIds ?? []}
                usesSmsFeature={config.usesSmsFeature}
                smsMinOrderTotal={config.smsMinOrderTotal ?? 0}
                smsCategoryIds={config.smsCategoryIds ?? []}
                maxDeliveryAttempts={config.maxDeliveryAttempts}
                maxTimeOutsideFreezer={config.maxTimeOutsideFreezer}
                onServiceLevelChanged={updateServiceLevel}
                onCategoryServiceLevelsChanged={updateCategoryServiceLevels}
                onProofOfDeliveryChanged={updateProofOfDelivery}
                onPodMinOrderTotalChanged={updatePodMinOrderTotal}
                onPodCategoryIdsChanged={updatePodCategoryIds}
                onSmsFeatureChanged={updateSmsFeature}
                onSmsMinOrderTotalChanged={updateSmsMinOrderTotal}
                onSmsCategoryIdsChanged={updateSmsCategoryIds}
                onMaxDeliveryAttemptsChanged={updateMaxDeliveryAttempts}
                onMaxTimeOutsideFreezerChanged={updateMaxTimeOutsideFreezer}
                requireAgeCheck={config.requireAgeCheck ?? false}
                ageCheckCategoryIds={config.ageCheckCategoryIds ?? []}
                onRequireAgeCheckChanged={updateRequireAgeCheck}
                onAgeCheckCategoryIdsChanged={updateAgeCheckCategoryIds}
              />
            )}

            {activeTab === 'advanced' && (
              <AdvancedCheckout
                isLoading={isWorkingRules}
                isSubRenewalsEnabled={config.isSubRenewalsEnabled}
                rules={parsedRules}
                isOrderFiltersEnabled={config.isOrderRulesEnabled}
                allOrdersAreTrunkrs={config.isAllOrdersAreTrunkrsEnabled}
                onAllOrdersAreTrunkrs={updateAllOrdersAreTrunkrs}
                onEnableOrderRules={updateUseOrderRules}
                onSaveRules={handleSaveRules}
                onIsSubRenewalsEnabled={updateIsSubRenewalsEnabled}
                isOrderNumberReferenceEnabled={config.isOrderNumberReferenceEnabled}
                onIsOrderNumberReferenceEnabled={updateIsOrderNumberReferenceEnabled}
              />
            )}

            {activeTab === 'system' && (
              <SystemPanel
                isWorking={isWorking}
                webhookIds={config.webhookIds}
                webhookUrl={config.webhookUrl}
                webhookError={webhookError}
                statusMapping={config.statusMapping}
                onSyncWebhooks={syncWebhooks}
                onRegisterWebhook={registerWebhook}
                onRemoveWebhook={removeWebhook}
                onStatusMappingChange={updateStatusMapping}
              />
            )}
          </div>
        </div>
      )}
    </CenteredContainer>
  )
}

export default AppContainer
