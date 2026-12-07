import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CashRegister } from './types'

type ToggleCashRegisterActiveResponse = {
  ok: true
  result: CashRegister
}

async function toggleCashRegisterActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleCashRegisterActiveResponse>(`/api/crm/cash-registers/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleCashRegisterActive, type ToggleCashRegisterActiveResponse }
