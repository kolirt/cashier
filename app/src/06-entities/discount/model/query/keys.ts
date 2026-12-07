import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetDiscountsParams } from '../../api'

const discountKeys = createQueryKeys('discount', {
  list: (params: GetDiscountsParams) => [params],
  detail: (id: string) => [id]
})

export { discountKeys }
