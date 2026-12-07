import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Privat24Transaction } from './types'

// 422 when the register has no Privat24 config — the caller decides how to present that.
type GetPrivat24TransactionsResponse = {
  ok: true
  result: {
    transactions: Privat24Transaction[]
  }
}

async function getPrivat24Transactions(registerId: string) {
  const { get } = useHttpRequest()
  return get<GetPrivat24TransactionsResponse>(`/api/crm/cash-registers/${registerId}/privat24/transactions`)
}

export { getPrivat24Transactions, type GetPrivat24TransactionsResponse }
