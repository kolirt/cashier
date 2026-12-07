import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetDeliveryMethodsParams } from '../../api'

const deliveryMethodKeys = createQueryKeys('deliveryMethod', {
  list: (params: GetDeliveryMethodsParams) => [params],
  detail: (id: string) => [id]
})

export { deliveryMethodKeys }
