import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { ClientsListMeta, ClientTransaction } from './types'

type GetClientTransactionsParams = {
  page?: number
  perPage?: number
}

type GetClientTransactionsResponse = {
  ok: true
  result: {
    items: ClientTransaction[]
    meta: ClientsListMeta
  }
}

async function getClientTransactions(clientId: string, params: GetClientTransactionsParams = {}) {
  const { get } = useHttpRequest()
  return get<GetClientTransactionsResponse>(`/api/crm/clients/${clientId}/transactions`, params)
}

export { getClientTransactions, type GetClientTransactionsParams, type GetClientTransactionsResponse }
