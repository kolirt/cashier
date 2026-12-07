import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Discount, DiscountsListMeta } from './types'

type GetDiscountsParams = {
  page?: number
  perPage?: number
  shop_id?: string
  region_id?: string
  product_variation_id?: string
  is_active?: boolean
}

type GetDiscountsResponse = {
  ok: true
  result: {
    items: Discount[]
    meta: DiscountsListMeta
  }
}

async function getDiscounts(params: GetDiscountsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetDiscountsResponse>('/api/crm/discounts', params)
}

export { getDiscounts, type GetDiscountsParams, type GetDiscountsResponse }
