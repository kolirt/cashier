import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { BalanceType } from './types'

type ToggleBalanceTypeActiveResponse = {
  ok: true
  result: BalanceType
}

async function toggleBalanceTypeActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleBalanceTypeActiveResponse>(`/api/crm/balance-types/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleBalanceTypeActive, type ToggleBalanceTypeActiveResponse }
