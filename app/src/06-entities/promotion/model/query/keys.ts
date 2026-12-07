import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetPromotionsParams } from '../../api'

const promotionKeys = createQueryKeys('promotion', {
  list: (params: GetPromotionsParams) => [params],
  detail: (id: string) => [id]
})

export { promotionKeys }
