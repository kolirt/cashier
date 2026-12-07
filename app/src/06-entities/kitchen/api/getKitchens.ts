import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Kitchen, KitchensListMeta } from './types'

type GetKitchensParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetKitchensResponse = {
  ok: true
  result: {
    items: Kitchen[]
    meta: KitchensListMeta
  }
}

async function getKitchens(params: GetKitchensParams = {}) {
  const { get } = useHttpRequest()
  return get<GetKitchensResponse>('/api/crm/kitchens', params)
}

export { getKitchens, type GetKitchensParams, type GetKitchensResponse }
