import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { City, CitiesListMeta } from './types'

type GetCitiesParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetCitiesResponse = {
  ok: true
  result: {
    items: City[]
    meta: CitiesListMeta
  }
}

async function getCities(params: GetCitiesParams = {}) {
  const { get } = useHttpRequest()
  return get<GetCitiesResponse>('/api/crm/cities', params)
}

export { getCities, type GetCitiesParams, type GetCitiesResponse }
