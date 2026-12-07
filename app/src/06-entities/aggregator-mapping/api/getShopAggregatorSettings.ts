import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { ShopAggregatorSettings } from './types'

type GetShopAggregatorSettingsResponse = {
  ok: true
  result: ShopAggregatorSettings
}

async function getShopAggregatorSettings(shopId: string) {
  const { get } = useHttpRequest()
  return get<GetShopAggregatorSettingsResponse>(`/api/crm/shops/${shopId}/aggregator-settings`)
}

export { getShopAggregatorSettings, type GetShopAggregatorSettingsResponse }
