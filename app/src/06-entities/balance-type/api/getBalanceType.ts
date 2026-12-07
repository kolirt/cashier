import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { BalanceType } from './types'

type GetBalanceTypeResponse = {
  ok: true
  result: BalanceType
}

async function getBalanceType(id: string) {
  const { get } = useHttpRequest()
  return get<GetBalanceTypeResponse>(`/api/crm/balance-types/${id}`)
}

export { getBalanceType, type GetBalanceTypeResponse }
