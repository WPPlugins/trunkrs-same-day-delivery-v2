import Axios from 'axios'

import constants from '../../../shared/constants'
import { Configuration, DaySchedule, ServiceLevel } from '.'

interface IntegrationResponse {
  integrationId: string
  organizationName: string
  accessToken: string
}

export interface AuditLogInnerEntry {
  type: 'ORDER_MATCH' | 'PLAIN_LOG'
  fieldName: string
  fieldValue: string
  comparisons: [
    {
      operator: string
      compareValue: string
      result: boolean
    },
  ]
}

export interface AuditLogEntry {
  orderId: string
  timestamp: string
  entries: AuditLogInnerEntry[]
}

export const decodeHtmlString = (htmlEncoded: string): string => {
  const txt = document.createElement('textarea')
  txt.innerHTML = htmlEncoded

  return txt.value
}

const makeForm = (
  action: string,
  nonce: string,
  fields: Record<string, string>,
): FormData => {
  const form = new FormData()
  form.append('action', action)
  form.append('_wpnonce', nonce)
  Object.entries(fields).forEach(([k, v]) => form.append(k, v))
  return form
}

// eslint-disable-next-line @typescript-eslint/ban-ts-comment
// @ts-ignore
const wpAjax = () => ajaxurl as string

export const doRegisterPlugin = async (
  userAccessToken: string,
  orgId: string,
  portalBaseUrl: string,
  portalApiBaseUrl: string,
  portalFrontendUrl: string,
  meta: { [key: string]: string },
  nonce: string,
): Promise<IntegrationResponse> => {
  const form = new FormData()
  form.append('action', 'trunkrs_wc_register-plugin')
  form.append('_wpnonce', nonce)
  form.append('userAccessToken', userAccessToken)
  form.append('organizationId', orgId)
  form.append('portalBaseUrl', portalBaseUrl)
  form.append('portalApiBaseUrl', portalApiBaseUrl)
  form.append('portalFrontendUrl', portalFrontendUrl)
  Object.entries(meta).forEach(([k, v]) => form.append(`metaBag[${k}]`, String(v)))

  const { data } = await Axios.request<IntegrationResponse>({
    method: 'POST',
    url: wpAjax(),
    data: form,
  })

  return data
}

export const doUpdateCartDarkLogo = async (value: boolean, nonce: string): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-cart-dark-logo', nonce, { cartUseDarkLogo: value.toString() }),
  })
}

export const doUpdateCheckoutDarkLogo = async (value: boolean, nonce: string): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-checkout-dark-logo', nonce, { checkoutUseDarkLogo: value.toString() }),
  })
}

export const doUpdateCartTextColor = async (value: string, nonce: string): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-cart-text-color', nonce, { cartTextColor: value }),
  })
}

export const doUpdateCheckoutTextColor = async (value: string, nonce: string): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-checkout-text-color', nonce, { checkoutTextColor: value }),
  })
}

export const doUpdateUseDarkRequest = async (
  isDarkLogo: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-dark', nonce, {
      isDarkLogo: isDarkLogo.toString(),
    }),
  })
}

export const doUpdateUseTntLinksRequest = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-tnt-links', nonce, {
      isEmailLinksEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateUseTntAccountsRequest = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-tnt-account', nonce, {
      isAccountTrackTraceEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateUseAllOrdersAreTrunkrsRequest = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-all-orders-are-trunkrs', nonce, {
      isAllOrdersAreTrunkrsEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateUseBigTextRequest = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-big-checkout-text', nonce, {
      isUseBigTextEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateSubRenewalsEnabled = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-sub-renewals', nonce, {
      isSubRenewalsEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateOrderNumberReferenceEnabled = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-order-number-reference', nonce, {
      isOrderNumberReferenceEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateOrderRulesEnabled = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-use-order-rules', nonce, {
      isOrderRulesEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateOrderRules = async (
  orderRules: string,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-order-rules', nonce, { orderRules }),
  })
}

export const doUpdateNativeDatepicker = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-datepicker', nonce, {
      isNativeDatepickerEnabled: isEnabled.toString(),
    }),
  })
}

export const doUpdateShowInCart = async (
  value: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-show-in-cart', nonce, {
      showInCart: value.toString(),
    }),
  })
}

export const doUpdateOrderValueAfterDiscount = async (
  value: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-order-value-after-discount', nonce, {
      orderValueAfterDiscount: value.toString(),
    }),
  })
}

export const doUpdatePortalPriceInclVat = async (
  value: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-portal-price-incl-vat', nonce, {
      portalPriceInclVat: value.toString(),
    }),
  })
}

export const doUpdateAutoSelect = async (
  value: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-auto-select', nonce, {
      autoSelectTrunkrs: value.toString(),
    }),
  })
}

export const doUpdateServiceLevel = async (
  level: Configuration['defaultServiceLevel'],
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-service-level', nonce, {
      serviceLevel: level,
    }),
  })
}

export const doUpdateProofOfDelivery = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-proof-of-delivery', nonce, {
      requireProofOfDelivery: isEnabled.toString(),
    }),
  })
}

export const doUpdateRequireAgeCheck = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-require-age-check', nonce, {
      requireAgeCheck: isEnabled.toString(),
    }),
  })
}

export const doUpdateAgeCheckCategoryIds = async (
  ids: number[],
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-age-check-category-ids', nonce, {
      ageCheckCategoryIds: JSON.stringify(ids),
    }),
  })
}

export const doUpdatePodCategoryIds = async (
  ids: number[],
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-pod-category-ids', nonce, {
      podCategoryIds: JSON.stringify(ids),
    }),
  })
}

export const doUpdateSmsCategoryIds = async (
  ids: number[],
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-sms-category-ids', nonce, {
      smsCategoryIds: JSON.stringify(ids),
    }),
  })
}

export const doUpdateSmsFeature = async (
  isEnabled: boolean,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-sms-feature', nonce, {
      usesSmsFeature: isEnabled.toString(),
    }),
  })
}

export const doUpdateMaxDeliveryAttempts = async (
  value: number,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-max-delivery-attempts', nonce, {
      maxDeliveryAttempts: value.toString(),
    }),
  })
}

export const doUpdateMaxTimeOutsideFreezer = async (
  value: number,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-max-time-outside-freezer', nonce, {
      maxTimeOutsideFreezer: value.toString(),
    }),
  })
}

export const doUpdateCutoffTimeOverride = async (
  value: string,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-cutoff-time-override', nonce, { cutoffTimeOverride: value }),
  })
}

export const doUpdateMaxDaysAhead = async (
  value: number,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-max-days-ahead', nonce, { maxDaysAhead: value.toString() }),
  })
}

export const doUpdateCheckoutText = async (
  value: string,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-checkout-text', nonce, { checkoutText: value }),
  })
}

export const doUpdateStatusMapping = async (
  mapping: Record<string, string>,
  nonce: string,
): Promise<void> => {
  const form = new FormData()
  form.append('action', 'trunkrs_wc_update-status-mapping')
  form.append('_wpnonce', nonce)
  // Send each entry as statusMapping[STATE_CODE]=wc_status
  Object.entries(mapping).forEach(([code, status]) => {
    form.append(`statusMapping[${code}]`, status)
  })
  await Axios.request({ method: 'POST', url: wpAjax(), data: form })
}

export interface PricingBracket {
  orderValue: number
  price: number
  country: string
  /** false when the plugin probed sample order values (older portal). */
  exact?: boolean
  /** Schedule the bracket belongs to (exact pricing only). 0 = Sunday, as JS getDay(). */
  days?: number[]
  startTime?: string
  endTime?: string
}

export const doGetPricingBrackets = async (nonce: string): Promise<PricingBracket[]> => {
  const { data } = await Axios.request<PricingBracket[]>({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_get-pricing-brackets', nonce, {}),
  })
  return data
}

export const doClearRateCache = async (nonce: string): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_clear-rate-cache', nonce, {}),
  })
}

export const doListWebhooks = async (nonce: string): Promise<{ webhookIds: Record<string, number> }> => {
  const { data } = await Axios.request<{ webhookIds: Record<string, number> }>({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_list-webhooks', nonce, {}),
  })
  return data
}

export const doRegisterWebhook = async (nonce: string): Promise<{ webhookIds: Record<string, number> }> => {
  const { data } = await Axios.request<{ webhookIds: Record<string, number> }>({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_register-webhook', nonce, {}),
  })
  return data
}

export const doRemoveWebhook = async (nonce: string): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_remove-webhook', nonce, {}),
  })
}

export const doUpdateCategoryServiceLevels = async (
  rules: Array<{ categoryId: number; serviceLevel: ServiceLevel }>,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-category-service-levels', nonce, {
      categoryServiceLevels: JSON.stringify(rules),
    }),
  })
}

export const doUpdateSmsMinOrderTotal = async (
  value: number,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-sms-min-order-total', nonce, {
      smsMinOrderTotal: value.toString(),
    }),
  })
}

export const doUpdatePodMinOrderTotal = async (
  value: number,
  nonce: string,
): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_update-pod-min-order-total', nonce, {
      podMinOrderTotal: value.toString(),
    }),
  })
}

export const doUpdateDaySchedule = async (
  schedule: DaySchedule,
  nonce: string,
): Promise<void> => {
  const form = new FormData()
  form.append('action', 'trunkrs_wc_update-day-schedule')
  form.append('_wpnonce', nonce)
  Object.entries(schedule).forEach(([day, entry]) => {
    if (entry) {
      form.append(`daySchedule[${day}][orderDay]`, entry.orderDay)
      form.append(`daySchedule[${day}][cutoffTime]`, entry.cutoffTime)
      form.append(`daySchedule[${day}][deliveryDay]`, entry.deliveryDay)
    }
  })
  await Axios.request({ method: 'POST', url: wpAjax(), data: form })
}

export const doDisconnect = async (nonce: string): Promise<void> => {
  await Axios.request({
    method: 'POST',
    url: wpAjax(),
    data: makeForm('trunkrs_wc_disconnect', nonce, {}),
  })
}

export const findAuditLogs = async (nonce: string): Promise<AuditLogEntry[]> => {
  const { data } = await Axios.get<AuditLogEntry[]>(`${wpAjax()}`, {
    params: { action: 'trunkrs_wc_get-order-logs', _wpnonce: nonce },
  })

  return data
}
