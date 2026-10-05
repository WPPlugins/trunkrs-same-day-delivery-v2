import React from 'react'
import { AxiosError } from 'axios'

import ConfigContext, { Configuration, DaySchedule, ServiceLevel } from '.'
import {
  doRegisterPlugin,
  doUpdateCartDarkLogo,
  doUpdateCheckoutDarkLogo,
  doUpdateCartTextColor,
  doUpdateCheckoutTextColor,
  doUpdateUseDarkRequest,
  doUpdateUseTntLinksRequest,
  doUpdateUseTntAccountsRequest,
  doUpdateUseAllOrdersAreTrunkrsRequest,
  doUpdateUseBigTextRequest,
  doUpdateOrderRulesEnabled,
  doUpdateOrderRules,
  doUpdateSubRenewalsEnabled,
  doUpdateOrderNumberReferenceEnabled,
  doUpdateNativeDatepicker,
  doUpdateShowInCart,
  doUpdateOrderValueAfterDiscount,
  doUpdatePortalPriceInclVat,
  doUpdateAutoSelect,
  doUpdateServiceLevel,
  doUpdateProofOfDelivery,
  doUpdateRequireAgeCheck,
  doUpdateAgeCheckCategoryIds,
  doUpdateSmsFeature,
  doUpdateMaxDeliveryAttempts,
  doUpdateMaxTimeOutsideFreezer,
  doUpdateCutoffTimeOverride,
  doUpdateMaxDaysAhead,
  doUpdateCheckoutText,
  doUpdateDaySchedule,
  doUpdateStatusMapping,
  doUpdateCategoryServiceLevels,
  doUpdatePodMinOrderTotal,
  doUpdatePodCategoryIds,
  doUpdateSmsMinOrderTotal,
  doUpdateSmsCategoryIds,
  doGetPricingBrackets,
  doClearRateCache,
  doListWebhooks,
  doRegisterWebhook,
  doRemoveWebhook,
  doDisconnect,
} from './helpers'

// Printed by TRUNKRS_WC_AssetLoader via wp_add_inline_script().
const initialConfig =
  (window as unknown as { trunkrsAdminConfig?: Configuration }).trunkrsAdminConfig ??
  ({} as Configuration)

const ConfigProvider: React.FC<React.PropsWithChildren> = ({ children }) => {
  const [isWorking, setWorking] = React.useState(false)
  const [webhookError, setWebhookError] = React.useState<string | null>(null)
  const [connectionError, setConnectionError] = React.useState<string | null>(null)
  const [config, setConfig] = React.useState<Configuration>(initialConfig)

  const nonce = config?.nonce ?? ''

  const prepareConfig = React.useCallback(
    async (accessToken: string, orgId: string, portalBaseUrl: string, portalApiBaseUrl: string, portalFrontendUrl: string): Promise<void> => {
      try {
        setWorking(true)
        setConnectionError(null)

        const result = await doRegisterPlugin(
          accessToken,
          orgId,
          portalBaseUrl,
          portalApiBaseUrl,
          portalFrontendUrl,
          config.metaBag,
          nonce,
        )

        setConfig({
          ...config,
          isConfigured: true,
          details: {
            integrationId: result.integrationId,
            organizationId: orgId,
            organizationName: result.organizationName,
            portalFrontendUrl,
          },
        })
      } catch (error) {
        const axiosError = error as AxiosError<{ error?: string; body?: string }>
        const detail = axiosError.response?.data
        const message = detail?.error
          ? `${detail.error}${detail.body ? `: ${detail.body}` : ''}`
          : (axiosError.message ?? 'Onbekende fout')
        setConnectionError(message)
        console.error('[Trunkrs] Registration failed:', message, axiosError)
      } finally {
        setWorking(false)
      }
    },
    [config, nonce],
  )

  const updateIsDarkLogo = React.useCallback(async () => {
    const next = !config.isDarkLogo
    setConfig({ ...config, isDarkLogo: next })
    doUpdateUseDarkRequest(next, nonce).catch(() =>
      setConfig({ ...config, isDarkLogo: config.isDarkLogo }),
    )
  }, [config, nonce])

  const updateCartDarkLogo = React.useCallback(async () => {
    const next = !config.cartUseDarkLogo
    setConfig({ ...config, cartUseDarkLogo: next })
    doUpdateCartDarkLogo(next, nonce).catch(() =>
      setConfig({ ...config, cartUseDarkLogo: config.cartUseDarkLogo }),
    )
  }, [config, nonce])

  const updateCheckoutDarkLogo = React.useCallback(async () => {
    const next = !config.checkoutUseDarkLogo
    setConfig({ ...config, checkoutUseDarkLogo: next })
    doUpdateCheckoutDarkLogo(next, nonce).catch(() =>
      setConfig({ ...config, checkoutUseDarkLogo: config.checkoutUseDarkLogo }),
    )
  }, [config, nonce])

  const updateCartTextColor = React.useCallback(async (value: string) => {
    setConfig({ ...config, cartTextColor: value })
    doUpdateCartTextColor(value, nonce).catch(() =>
      setConfig({ ...config, cartTextColor: config.cartTextColor }),
    )
  }, [config, nonce])

  const updateCheckoutTextColor = React.useCallback(async (value: string) => {
    setConfig({ ...config, checkoutTextColor: value })
    doUpdateCheckoutTextColor(value, nonce).catch(() =>
      setConfig({ ...config, checkoutTextColor: config.checkoutTextColor }),
    )
  }, [config, nonce])

  const updateTntLinks = React.useCallback(async () => {
    const next = !config.isEmailLinksEnabled
    setConfig({ ...config, isEmailLinksEnabled: next })
    doUpdateUseTntLinksRequest(next, nonce).catch(() =>
      setConfig({ ...config, isEmailLinksEnabled: config.isEmailLinksEnabled }),
    )
  }, [config, nonce])

  const updateTntActions = React.useCallback(async () => {
    const next = !config.isAccountTrackTraceEnabled
    setConfig({ ...config, isAccountTrackTraceEnabled: next })
    doUpdateUseTntAccountsRequest(next, nonce).catch(() =>
      setConfig({
        ...config,
        isAccountTrackTraceEnabled: config.isAccountTrackTraceEnabled,
      }),
    )
  }, [config, nonce])

  const updateAllOrdersAreTrunkrs = React.useCallback(async () => {
    const next = !config.isAllOrdersAreTrunkrsEnabled
    setConfig({ ...config, isAllOrdersAreTrunkrsEnabled: next })
    doUpdateUseAllOrdersAreTrunkrsRequest(next, nonce).catch(() =>
      setConfig({
        ...config,
        isAllOrdersAreTrunkrsEnabled: config.isAllOrdersAreTrunkrsEnabled,
      }),
    )
  }, [config, nonce])

  const updateIsSubRenewalsEnabled = React.useCallback(async () => {
    const next = !config.isSubRenewalsEnabled
    setConfig({ ...config, isSubRenewalsEnabled: next })
    doUpdateSubRenewalsEnabled(next, nonce).catch(() =>
      setConfig({ ...config, isSubRenewalsEnabled: config.isSubRenewalsEnabled }),
    )
  }, [config, nonce])

  const updateIsOrderNumberReferenceEnabled = React.useCallback(async () => {
    const next = !config.isOrderNumberReferenceEnabled
    setConfig({ ...config, isOrderNumberReferenceEnabled: next })
    doUpdateOrderNumberReferenceEnabled(next, nonce).catch(() =>
      setConfig({
        ...config,
        isOrderNumberReferenceEnabled: config.isOrderNumberReferenceEnabled,
      }),
    )
  }, [config, nonce])

  const updateUseBigText = React.useCallback(async () => {
    const next = !config.isBigTextEnabled
    setConfig({ ...config, isBigTextEnabled: next })
    doUpdateUseBigTextRequest(next, nonce).catch(() =>
      setConfig({ ...config, isBigTextEnabled: config.isBigTextEnabled }),
    )
  }, [config, nonce])

  const updateUseOrderRules = React.useCallback(async () => {
    const next = !config.isOrderRulesEnabled
    setConfig({ ...config, isOrderRulesEnabled: next })
    doUpdateOrderRulesEnabled(next, nonce).catch(() =>
      setConfig({ ...config, isOrderRulesEnabled: config.isOrderRulesEnabled }),
    )
  }, [config, nonce])

  const updateOrderRules = React.useCallback(
    async (orderRules: string) => {
      setConfig({ ...config, orderRules })
      doUpdateOrderRules(orderRules, nonce).catch(() =>
        setConfig({ ...config, orderRules: config.orderRules }),
      )
    },
    [config, nonce],
  )

  const updateNativeDatepicker = React.useCallback(async () => {
    const next = !config.isNativeDatepickerEnabled
    setConfig({ ...config, isNativeDatepickerEnabled: next })
    doUpdateNativeDatepicker(next, nonce).catch(() =>
      setConfig({
        ...config,
        isNativeDatepickerEnabled: config.isNativeDatepickerEnabled,
      }),
    )
  }, [config, nonce])

  const updateShowInCart = React.useCallback(async () => {
    const next = !config.showInCart
    setConfig({ ...config, showInCart: next })
    doUpdateShowInCart(next, nonce).catch(() =>
      setConfig({ ...config, showInCart: config.showInCart }),
    )
  }, [config, nonce])

  const updateOrderValueAfterDiscount = React.useCallback(async () => {
    const current = config.orderValueAfterDiscount ?? true
    setConfig({ ...config, orderValueAfterDiscount: !current })
    doUpdateOrderValueAfterDiscount(!current, nonce).catch(() =>
      setConfig({ ...config, orderValueAfterDiscount: current }),
    )
  }, [config, nonce])

  const updatePortalPriceInclVat = React.useCallback(async () => {
    const current = config.portalPriceInclVat ?? false
    setConfig({ ...config, portalPriceInclVat: !current })
    doUpdatePortalPriceInclVat(!current, nonce).catch(() =>
      setConfig({ ...config, portalPriceInclVat: current }),
    )
  }, [config, nonce])

  const updateAutoSelect = React.useCallback(async () => {
    const next = !config.autoSelectTrunkrs
    setConfig({ ...config, autoSelectTrunkrs: next })
    doUpdateAutoSelect(next, nonce).catch(() =>
      setConfig({ ...config, autoSelectTrunkrs: config.autoSelectTrunkrs }),
    )
  }, [config, nonce])

  const updateServiceLevel = React.useCallback(
    async (level: Configuration['defaultServiceLevel']) => {
      setConfig({ ...config, defaultServiceLevel: level })
      doUpdateServiceLevel(level, nonce).catch(() =>
        setConfig({ ...config, defaultServiceLevel: config.defaultServiceLevel }),
      )
    },
    [config, nonce],
  )

  const updateProofOfDelivery = React.useCallback(async () => {
    const next = !config.requireProofOfDelivery
    setConfig({ ...config, requireProofOfDelivery: next })
    doUpdateProofOfDelivery(next, nonce).catch(() =>
      setConfig({
        ...config,
        requireProofOfDelivery: config.requireProofOfDelivery,
      }),
    )
  }, [config, nonce])

  const updateRequireAgeCheck = React.useCallback(async () => {
    const next = !config.requireAgeCheck
    setConfig({ ...config, requireAgeCheck: next })
    doUpdateRequireAgeCheck(next, nonce).catch(() =>
      setConfig({ ...config, requireAgeCheck: config.requireAgeCheck }),
    )
  }, [config, nonce])

  const updateAgeCheckCategoryIds = React.useCallback(
    async (ids: number[]) => {
      setConfig({ ...config, ageCheckCategoryIds: ids })
      doUpdateAgeCheckCategoryIds(ids, nonce).catch(() =>
        setConfig({ ...config, ageCheckCategoryIds: config.ageCheckCategoryIds }),
      )
    },
    [config, nonce],
  )

  const updateSmsFeature = React.useCallback(async () => {
    const next = !config.usesSmsFeature
    setConfig({ ...config, usesSmsFeature: next })
    doUpdateSmsFeature(next, nonce).catch(() =>
      setConfig({ ...config, usesSmsFeature: config.usesSmsFeature }),
    )
  }, [config, nonce])

  const updateMaxDeliveryAttempts = React.useCallback(
    async (value: number) => {
      setConfig({ ...config, maxDeliveryAttempts: value })
      doUpdateMaxDeliveryAttempts(value, nonce).catch(() =>
        setConfig({
          ...config,
          maxDeliveryAttempts: config.maxDeliveryAttempts,
        }),
      )
    },
    [config, nonce],
  )

  const updateMaxTimeOutsideFreezer = React.useCallback(
    async (value: number) => {
      setConfig({ ...config, maxTimeOutsideFreezer: value })
      doUpdateMaxTimeOutsideFreezer(value, nonce).catch(() =>
        setConfig({
          ...config,
          maxTimeOutsideFreezer: config.maxTimeOutsideFreezer,
        }),
      )
    },
    [config, nonce],
  )

  const updateCutoffTimeOverride = React.useCallback(
    async (value: string) => {
      setConfig({ ...config, cutoffTimeOverride: value })
      doUpdateCutoffTimeOverride(value, nonce).catch(() =>
        setConfig({ ...config, cutoffTimeOverride: config.cutoffTimeOverride }),
      )
    },
    [config, nonce],
  )

  const updateMaxDaysAhead = React.useCallback(
    async (value: number) => {
      setConfig({ ...config, maxDaysAhead: value })
      doUpdateMaxDaysAhead(value, nonce).catch(() =>
        setConfig({ ...config, maxDaysAhead: config.maxDaysAhead }),
      )
    },
    [config, nonce],
  )

  const updateCheckoutText = React.useCallback(
    async (value: string) => {
      setConfig({ ...config, checkoutText: value })
      doUpdateCheckoutText(value, nonce).catch(() =>
        setConfig({ ...config, checkoutText: config.checkoutText }),
      )
    },
    [config, nonce],
  )

  const updateDaySchedule = React.useCallback(
    async (schedule: DaySchedule) => {
      setConfig({ ...config, daySchedule: schedule })
      doUpdateDaySchedule(schedule, nonce).catch(() =>
        setConfig({ ...config, daySchedule: config.daySchedule }),
      )
    },
    [config, nonce],
  )

  const updateStatusMapping = React.useCallback(
    async (mapping: Record<string, string>) => {
      setConfig({ ...config, statusMapping: mapping })
      doUpdateStatusMapping(mapping, nonce).catch(() =>
        setConfig({ ...config, statusMapping: config.statusMapping }),
      )
    },
    [config, nonce],
  )

  const updateCategoryServiceLevels = React.useCallback(
    async (rules: Array<{ categoryId: number; serviceLevel: ServiceLevel }>) => {
      setConfig({ ...config, categoryServiceLevels: rules })
      doUpdateCategoryServiceLevels(rules, nonce).catch(() =>
        setConfig({ ...config, categoryServiceLevels: config.categoryServiceLevels }),
      )
    },
    [config, nonce],
  )

  const updatePodMinOrderTotal = React.useCallback(
    async (value: number) => {
      setConfig({ ...config, podMinOrderTotal: value })
      doUpdatePodMinOrderTotal(value, nonce).catch(() =>
        setConfig({ ...config, podMinOrderTotal: config.podMinOrderTotal }),
      )
    },
    [config, nonce],
  )

  const updateSmsMinOrderTotal = React.useCallback(
    async (value: number) => {
      setConfig({ ...config, smsMinOrderTotal: value })
      doUpdateSmsMinOrderTotal(value, nonce).catch(() =>
        setConfig({ ...config, smsMinOrderTotal: config.smsMinOrderTotal }),
      )
    },
    [config, nonce],
  )

  const updatePodCategoryIds = React.useCallback(
    async (ids: number[]) => {
      setConfig({ ...config, podCategoryIds: ids })
      doUpdatePodCategoryIds(ids, nonce).catch(() =>
        setConfig({ ...config, podCategoryIds: config.podCategoryIds }),
      )
    },
    [config, nonce],
  )

  const updateSmsCategoryIds = React.useCallback(
    async (ids: number[]) => {
      setConfig({ ...config, smsCategoryIds: ids })
      doUpdateSmsCategoryIds(ids, nonce).catch(() =>
        setConfig({ ...config, smsCategoryIds: config.smsCategoryIds }),
      )
    },
    [config, nonce],
  )

  const getPricingBrackets = React.useCallback(
    () => doGetPricingBrackets(nonce),
    [nonce],
  )

  const clearRateCache = React.useCallback(async () => {
    await doClearRateCache(nonce).catch((err) =>
      console.error('[Trunkrs] Failed to clear rate cache:', err),
    )
  }, [nonce])

  const syncWebhooks = React.useCallback(async () => {
    setWorking(true)
    try {
      const result = await doListWebhooks(nonce)
      setConfig({ ...config, webhookIds: result.webhookIds })
    } catch (error) {
      console.error('[Trunkrs] Failed to list webhooks:', error)
    } finally {
      setWorking(false)
    }
  }, [config, nonce])

  const registerWebhook = React.useCallback(async () => {
    setWorking(true)
    setWebhookError(null)
    try {
      const result = await doRegisterWebhook(nonce)
      setConfig({ ...config, webhookIds: result.webhookIds })
    } catch (error) {
      const axiosError = error as AxiosError<{ error?: string; body?: string }>
      const detail = axiosError.response?.data
      const message = detail?.error
        ? `${detail.error}${detail.body ? `: ${detail.body}` : ''}`
        : (axiosError.message ?? 'Onbekende fout')
      setWebhookError(message)
      console.error('[Trunkrs] Webhook registration failed:', message, axiosError)
    } finally {
      setWorking(false)
    }
  }, [config, nonce])

  const disconnect = React.useCallback(async () => {
    setWorking(true)
    try {
      await doDisconnect(nonce)
      setConfig({ ...config, isConfigured: false, details: undefined as any, webhookIds: {} })
    } catch (error) {
      console.error('[Trunkrs] Disconnect failed:', error)
    } finally {
      setWorking(false)
    }
  }, [config, nonce])

  const removeWebhook = React.useCallback(async () => {
    setWorking(true)
    try {
      await doRemoveWebhook(nonce)
      setConfig({ ...config, webhookIds: {} })
    } catch (error) {
      console.error(error)
    } finally {
      setWorking(false)
    }
  }, [config, nonce])

  const contextValue = React.useMemo(
    () => ({
      isWorking,
      webhookError,
      connectionError,
      config,
      prepareConfig,
      updateIsDarkLogo,
      updateCartDarkLogo,
      updateCheckoutDarkLogo,
      updateCartTextColor,
      updateCheckoutTextColor,
      updateTntLinks,
      updateTntActions,
      updateAllOrdersAreTrunkrs,
      updateUseBigText,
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
    }),
    [
      config,
      isWorking,
      webhookError,
      connectionError,
      prepareConfig,
      updateIsDarkLogo,
      updateCartDarkLogo,
      updateCheckoutDarkLogo,
      updateCartTextColor,
      updateCheckoutTextColor,
      updateTntActions,
      updateTntLinks,
      updateAllOrdersAreTrunkrs,
      updateUseBigText,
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
    ],
  )

  return (
    <ConfigContext.Provider value={contextValue}>
      {children}
    </ConfigContext.Provider>
  )
}

export default ConfigProvider
