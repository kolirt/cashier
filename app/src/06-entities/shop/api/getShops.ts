import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Shop, ShopsListMeta } from './types'

type GetShopsParams = {
  page?: number
  perPage?: number
  search?: string
}

type GetShopsResponse = {
  ok: true
  result: {
    items: Shop[]
    meta: ShopsListMeta
  }
}

async function getShops(params: GetShopsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetShopsResponse>('/api/crm/shops', params)
}

export { getShops, type GetShopsParams, type GetShopsResponse }
