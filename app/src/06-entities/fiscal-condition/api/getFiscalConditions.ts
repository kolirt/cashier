import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { FiscalCondition, FiscalConditionsListMeta } from './types'

type GetFiscalConditionsParams = {
  page?: number
  perPage?: number
  shop_id?: string
}

type GetFiscalConditionsResponse = {
  ok: true
  result: {
    items: FiscalCondition[]
    meta: FiscalConditionsListMeta
  }
}

async function getFiscalConditions(params: GetFiscalConditionsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetFiscalConditionsResponse>('/api/crm/fiscal-conditions', params)
}

export { getFiscalConditions, type GetFiscalConditionsParams, type GetFiscalConditionsResponse }
