import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetBalanceTypesParams } from '../../api'

const balanceTypeKeys = createQueryKeys('balanceType', {
  list: (params: GetBalanceTypesParams) => [params],
  detail: (id: string) => [id]
})

export { balanceTypeKeys }
