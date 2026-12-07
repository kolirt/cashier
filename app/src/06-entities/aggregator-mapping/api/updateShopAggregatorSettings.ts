import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { ShopAggregatorSettings } from './types'

type UpdateShopAggregatorSettingsPayload = {
  delivery_code?: string | null
  surcharge_code?: string | null
  service_fee_code?: string | null
  default_product_code?: string | null
}

type UpdateShopAggregatorSettingsOptions = {
  form?: ValidationFormSink
}

type UpdateShopAggregatorSettingsResponse = {
  ok: true
  result: ShopAggregatorSettings
}

async function updateShopAggregatorSettings(
  shopId: string,
  payload: UpdateShopAggregatorSettingsPayload,
  options: UpdateShopAggregatorSettingsOptions = {}
) {
  const { put } = useHttpRequest()
  return put<UpdateShopAggregatorSettingsResponse>(`/api/crm/shops/${shopId}/aggregator-settings`, payload, {
    asJson: true,
    form: options.form
  })
}

export {
  updateShopAggregatorSettings,
  type UpdateShopAggregatorSettingsOptions,
  type UpdateShopAggregatorSettingsPayload,
  type UpdateShopAggregatorSettingsResponse
}
