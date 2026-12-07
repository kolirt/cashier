import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Region, RegionsListMeta } from './types'

type GetRegionsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  is_active?: boolean
}

type GetRegionsResponse = {
  ok: true
  result: {
    items: Region[]
    meta: RegionsListMeta
  }
}

async function getRegions(params: GetRegionsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetRegionsResponse>('/api/crm/regions', params)
}

export { getRegions, type GetRegionsParams, type GetRegionsResponse }
