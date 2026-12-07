import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CashRegister } from './types'

type GetCashRegisterResponse = {
  ok: true
  result: CashRegister
}

async function getCashRegister(id: string) {
  const { get } = useHttpRequest()
  return get<GetCashRegisterResponse>(`/api/crm/cash-registers/${id}`)
}

export { getCashRegister, type GetCashRegisterResponse }
