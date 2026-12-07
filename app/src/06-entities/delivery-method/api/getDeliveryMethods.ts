import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { DeliveryMethod, DeliveryMethodsListMeta } from './types'

type GetDeliveryMethodsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetDeliveryMethodsResponse = {
  ok: true
  result: {
    items: DeliveryMethod[]
    meta: DeliveryMethodsListMeta
  }
}

async function getDeliveryMethods(params: GetDeliveryMethodsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetDeliveryMethodsResponse>('/api/crm/delivery-methods', params)
}

export { getDeliveryMethods, type GetDeliveryMethodsParams, type GetDeliveryMethodsResponse }
