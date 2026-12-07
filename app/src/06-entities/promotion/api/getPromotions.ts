import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promotion, PromotionsListMeta } from './types'

type GetPromotionsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetPromotionsResponse = {
  ok: true
  result: {
    items: Promotion[]
    meta: PromotionsListMeta
  }
}

async function getPromotions(params: GetPromotionsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetPromotionsResponse>('/api/crm/promotions', params)
}

export { getPromotions, type GetPromotionsParams, type GetPromotionsResponse }
