import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetProductVariationsParams } from '../../api'

const productVariationKeys = createQueryKeys('product-variation', {
  list: (params: GetProductVariationsParams) => [params],
  detail: (id: string) => [id]
})

export { productVariationKeys }
