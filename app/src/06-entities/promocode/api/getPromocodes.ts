import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promocode, PromocodesListMeta } from './types'

type GetPromocodesParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetPromocodesResponse = {
  ok: true
  result: {
    items: Promocode[]
    meta: PromocodesListMeta
  }
}

async function getPromocodes(params: GetPromocodesParams = {}) {
  const { get } = useHttpRequest()
  return get<GetPromocodesResponse>('/api/crm/promocodes', params)
}

export { getPromocodes, type GetPromocodesParams, type GetPromocodesResponse }
