import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetShopsParams } from '../../api'

const shopKeys = createQueryKeys('shop', {
  list: (params: GetShopsParams) => [params],
  detail: (id: string) => [id]
})

export { shopKeys }
