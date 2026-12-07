import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetOrdersParams } from '../../api'

const orderKeys = createQueryKeys('order', {
  list: (params: GetOrdersParams) => [params],
  detail: (id: string) => [id],
  receipts: (orderId: string) => [orderId]
})

export { orderKeys }
