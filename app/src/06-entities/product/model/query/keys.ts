import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetProductsParams } from '../../api'

const productKeys = createQueryKeys('product', {
  list: (params: GetProductsParams) => [params],
  detail: (id: string) => [id]
})

export { productKeys }
