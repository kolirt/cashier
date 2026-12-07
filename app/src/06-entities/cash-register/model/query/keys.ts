import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetCashRegistersParams } from '../../api'

const cashRegisterKeys = createQueryKeys('cashRegister', {
  list: (params: GetCashRegistersParams) => [params],
  detail: (id: string) => [id],
  privat24Balances: (id: string) => [id, 'privat24-balances'],
  privat24Transactions: (id: string) => [id, 'privat24-transactions']
})

export { cashRegisterKeys }
