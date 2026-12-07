import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetPaymentMethodsParams } from '../../api'

const paymentMethodKeys = createQueryKeys('paymentMethod', {
  list: (params: GetPaymentMethodsParams) => [params],
  detail: (id: string) => [id]
})

export { paymentMethodKeys }
