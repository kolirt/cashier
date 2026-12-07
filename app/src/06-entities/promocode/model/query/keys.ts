import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetPromocodesParams } from '../../api'

const promocodeKeys = createQueryKeys('promocode', {
  list: (params: GetPromocodesParams) => [params],
  detail: (id: string) => [id]
})

export { promocodeKeys }
