import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Zone, ZonesListMeta } from './types'

type GetZonesParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  kitchen_id?: string
  is_active?: boolean
}

type GetZonesResponse = {
  ok: true
  result: {
    items: Zone[]
    meta: ZonesListMeta
  }
}

async function getZones(params: GetZonesParams = {}) {
  const { get } = useHttpRequest()
  return get<GetZonesResponse>('/api/crm/zones', params)
}

export { getZones, type GetZonesParams, type GetZonesResponse }
