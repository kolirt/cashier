import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Street, StreetsListMeta } from './types'

type GetStreetsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  city_id?: string
  is_active?: boolean
}

type GetStreetsResponse = {
  ok: true
  result: {
    items: Street[]
    meta: StreetsListMeta
  }
}

async function getStreets(params: GetStreetsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetStreetsResponse>('/api/crm/streets', params)
}

export { getStreets, type GetStreetsParams, type GetStreetsResponse }
