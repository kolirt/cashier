import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { BalanceType, BalanceTypesListMeta } from './types'

type GetBalanceTypesParams = {
  page?: number
  perPage?: number
  search?: string
  shop_id?: string
  region_id?: string
  is_active?: boolean
}

type GetBalanceTypesResponse = {
  ok: true
  result: {
    items: BalanceType[]
    meta: BalanceTypesListMeta
  }
}

async function getBalanceTypes(params: GetBalanceTypesParams = {}) {
  const { get } = useHttpRequest()
  return get<GetBalanceTypesResponse>('/api/crm/balance-types', params)
}

export { getBalanceTypes, type GetBalanceTypesParams, type GetBalanceTypesResponse }
