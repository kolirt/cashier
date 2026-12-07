import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { FiscalCondition } from './types'

type GetFiscalConditionResponse = {
  ok: true
  result: FiscalCondition
}

async function getFiscalCondition(id: string) {
  const { get } = useHttpRequest()
  return get<GetFiscalConditionResponse>(`/api/crm/fiscal-conditions/${id}`)
}

export { getFiscalCondition, type GetFiscalConditionResponse }
