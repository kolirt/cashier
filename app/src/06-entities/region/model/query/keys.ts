import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetRegionsParams } from '../../api'

const regionKeys = createQueryKeys('region', {
  list: (params: GetRegionsParams) => [params],
  detail: (id: string) => [id]
})

export { regionKeys }
