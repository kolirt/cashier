import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetCitiesParams } from '../../api'

const cityKeys = createQueryKeys('city', {
  list: (params: GetCitiesParams) => [params],
  detail: (id: string) => [id]
})

export { cityKeys }
