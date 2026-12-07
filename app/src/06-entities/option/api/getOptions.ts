import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CatalogOption, OptionsListMeta } from './types'

type GetOptionsParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetOptionsResponse = {
  ok: true
  result: {
    items: CatalogOption[]
    meta: OptionsListMeta
  }
}

async function getOptions(params: GetOptionsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetOptionsResponse>('/api/crm/options', params)
}

export { getOptions, type GetOptionsParams, type GetOptionsResponse }
