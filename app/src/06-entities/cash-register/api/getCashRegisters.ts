import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CashRegister, CashRegistersListMeta } from './types'

type GetCashRegistersParams = {
  page?: number
  perPage?: number
  search?: string
  is_active?: boolean
}

type GetCashRegistersResponse = {
  ok: true
  result: {
    items: CashRegister[]
    meta: CashRegistersListMeta
  }
}

async function getCashRegisters(params: GetCashRegistersParams = {}) {
  const { get } = useHttpRequest()
  return get<GetCashRegistersResponse>('/api/crm/cash-registers', params)
}

export { getCashRegisters, type GetCashRegistersParams, type GetCashRegistersResponse }
