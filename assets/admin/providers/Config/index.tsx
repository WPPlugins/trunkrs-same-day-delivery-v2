import React from 'react'
import { PricingBracket } from './helpers'

export type { PricingBracket }

export type ServiceLevel = 'SAME_DAY' | 'SAME_DAY_FOOD' | 'SAME_DAY_FROZEN_FOOD'

export interface DayScheduleEntry {
  orderDay: string
  cutoffTime: string
  deliveryDay: string
}

// Keyed by ISO weekday string: '1'=Monday … '7'=Sunday
export type DaySchedule = Partial<Record<string, DayScheduleEntry>>

export interface Configuration {
  isConfigured: boolean
  isDarkLogo: boolean
  cartUseDarkLogo: boolean
  checkoutUseDarkLogo: boolean
  cartTextColor: string
  checkoutTextColor: string
  isBigTextEnabled: boolean
  isEmailLinksEnabled: boolean
  isAccountTrackTraceEnabled: boolean
  isAllOrdersAreTrunkrsEnabled: boolean
  isOrderRulesEnabled: boolean
  isSubRenewalsEnabled: boolean
  isOrderNumberReferenceEnabled: boolean
  isNativeDatepickerEnabled: boolean
  showInCart: boolean
  orderValueAfterDiscount?: boolean
  portalPriceInclVat?: boolean
  autoSelectTrunkrs: boolean
  orderRules: string
  // Service level & feature codes
  defaultServiceLevel: ServiceLevel
  requireProofOfDelivery: boolean
  requireAgeCheck: boolean
  ageCheckCategoryIds: number[]
  usesSmsFeature: boolean
  maxDeliveryAttempts: number
  maxTimeOutsideFreezer: number
  cutoffTimeOverride: string
  maxDaysAhead: number
  checkoutText: string
  daySchedule: DaySchedule
  // Portal plan name: 'SameDay' | 'NextDay' | '' (unknown/not yet fetched)
  merchantPlan: string
  isRootOrganization: boolean
  // Trunkrs state code → WC order status overrides ('' = use default, 'none' = disable)
  statusMapping: Record<string, string>
  // Shipment feature rules
  categoryServiceLevels: Array<{ categoryId: number; serviceLevel: ServiceLevel }>
  podMinOrderTotal: number
  podCategoryIds: number[]
  smsMinOrderTotal: number
  smsCategoryIds: number[]
  wcCategories: Array<{ id: number; name: string }>
  locale: string
  // Timeslots
  timeslotsUrl: string
  // Webhooks
  webhookIds: Record<string, number>
  webhookUrl: string
  // Details
  details: {
    integrationId: string
    organizationId: string
    organizationName: string
    portalFrontendUrl: string
  }
  metaBag: { [key: string]: string }
  nonce: string
}

export type ConfigContext = {
  isWorking: boolean
  webhookError: string | null
  connectionError: string | null
  config: Configuration | null
  prepareConfig: (accessToken: string, orgId: string, portalBaseUrl: string, portalApiBaseUrl: string, portalFrontendUrl: string) => Promise<void>
  updateUseBigText: () => Promise<void>
  updateIsDarkLogo: () => Promise<void>
  updateCartDarkLogo: () => Promise<void>
  updateCheckoutDarkLogo: () => Promise<void>
  updateCartTextColor: (value: string) => Promise<void>
  updateCheckoutTextColor: (value: string) => Promise<void>
  updateTntLinks: () => Promise<void>
  updateTntActions: () => Promise<void>
  updateAllOrdersAreTrunkrs: () => Promise<void>
  updateUseOrderRules: () => Promise<void>
  updateIsSubRenewalsEnabled: () => Promise<void>
  updateIsOrderNumberReferenceEnabled: () => Promise<void>
  updateOrderRules: (orderRules: string) => Promise<void>
  updateNativeDatepicker: () => Promise<void>
  updateShowInCart: () => Promise<void>
  updateOrderValueAfterDiscount: () => Promise<void>
  updatePortalPriceInclVat: () => Promise<void>
  updateAutoSelect: () => Promise<void>
  updateServiceLevel: (level: Configuration['defaultServiceLevel']) => Promise<void>
  updateProofOfDelivery: () => Promise<void>
  updateRequireAgeCheck: () => Promise<void>
  updateAgeCheckCategoryIds: (ids: number[]) => Promise<void>
  updateSmsFeature: () => Promise<void>
  updateMaxDeliveryAttempts: (value: number) => Promise<void>
  updateMaxTimeOutsideFreezer: (value: number) => Promise<void>
  updateCutoffTimeOverride: (value: string) => Promise<void>
  updateMaxDaysAhead: (value: number) => Promise<void>
  updateCheckoutText: (value: string) => Promise<void>
  updateDaySchedule: (schedule: DaySchedule) => Promise<void>
  updateStatusMapping: (mapping: Record<string, string>) => Promise<void>
  updateCategoryServiceLevels: (rules: Array<{ categoryId: number; serviceLevel: ServiceLevel }>) => Promise<void>
  updatePodMinOrderTotal: (value: number) => Promise<void>
  updatePodCategoryIds: (ids: number[]) => Promise<void>
  updateSmsMinOrderTotal: (value: number) => Promise<void>
  updateSmsCategoryIds: (ids: number[]) => Promise<void>
  getPricingBrackets: () => Promise<PricingBracket[]>
  clearRateCache: () => Promise<void>
  syncWebhooks: () => Promise<void>
  registerWebhook: () => Promise<void>
  removeWebhook: () => Promise<void>
  disconnect: () => Promise<void>
}

const ConfigContext = React.createContext<ConfigContext>({
  isWorking: false,
  webhookError: null,
  connectionError: null,
  config: null,
  prepareConfig: () => { throw new Error('Not implemented!') },
  updateUseBigText: () => { throw new Error('Not implemented') },
  updateIsDarkLogo: () => { throw new Error('Not implemented!') },
  updateCartDarkLogo: () => { throw new Error('Not implemented!') },
  updateCheckoutDarkLogo: () => { throw new Error('Not implemented!') },
  updateCartTextColor: () => { throw new Error('Not implemented!') },
  updateCheckoutTextColor: () => { throw new Error('Not implemented!') },
  updateTntLinks: () => { throw new Error('Not implemented!') },
  updateTntActions: () => { throw new Error('Not implemented!') },
  updateAllOrdersAreTrunkrs: () => { throw new Error('Not implemented!') },
  updateUseOrderRules: () => { throw new Error('Not implemented!') },
  updateOrderRules: () => { throw new Error('Not implemented!') },
  updateIsSubRenewalsEnabled: () => { throw new Error('Not implemented!') },
  updateIsOrderNumberReferenceEnabled: () => { throw new Error('Not implemented!') },
  updateNativeDatepicker: () => { throw new Error('Not implemented!') },
  updateShowInCart: () => { throw new Error('Not implemented!') },
  updateOrderValueAfterDiscount: () => { throw new Error('Not implemented!') },
  updatePortalPriceInclVat: () => { throw new Error('Not implemented!') },
  updateAutoSelect: () => { throw new Error('Not implemented!') },
  updateServiceLevel: () => { throw new Error('Not implemented!') },
  updateProofOfDelivery: () => { throw new Error('Not implemented!') },
  updateRequireAgeCheck: () => { throw new Error('Not implemented!') },
  updateAgeCheckCategoryIds: () => { throw new Error('Not implemented!') },
  updateSmsFeature: () => { throw new Error('Not implemented!') },
  updateMaxDeliveryAttempts: () => { throw new Error('Not implemented!') },
  updateMaxTimeOutsideFreezer: () => { throw new Error('Not implemented!') },
  updateCutoffTimeOverride: () => { throw new Error('Not implemented!') },
  updateMaxDaysAhead: () => { throw new Error('Not implemented!') },
  updateCheckoutText: () => { throw new Error('Not implemented!') },
  updateDaySchedule: () => { throw new Error('Not implemented!') },
  updateStatusMapping: () => { throw new Error('Not implemented!') },
  updateCategoryServiceLevels: () => { throw new Error('Not implemented!') },
  updatePodMinOrderTotal: () => { throw new Error('Not implemented!') },
  updatePodCategoryIds: () => { throw new Error('Not implemented!') },
  updateSmsMinOrderTotal: () => { throw new Error('Not implemented!') },
  updateSmsCategoryIds: () => { throw new Error('Not implemented!') },
  getPricingBrackets: () => { throw new Error('Not implemented!') },
  clearRateCache: () => { throw new Error('Not implemented!') },
  syncWebhooks: () => { throw new Error('Not implemented!') },
  registerWebhook: () => { throw new Error('Not implemented!') },
  removeWebhook: () => { throw new Error('Not implemented!') },
  disconnect: () => { throw new Error('Not implemented!') },
})

export default ConfigContext
