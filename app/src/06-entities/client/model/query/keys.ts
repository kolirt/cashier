import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetClientsParams, GetClientTransactionsParams } from '../../api'

const clientKeys = createQueryKeys('client', {
  list: (params: GetClientsParams) => [params],
  detail: (id: string) => [id],
  transactions: (id: string, params: GetClientTransactionsParams) => [id, params]
})

export { clientKeys }
