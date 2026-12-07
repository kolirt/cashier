import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetStreetsParams } from '../../api'

const streetKeys = createQueryKeys('street', {
  list: (params: GetStreetsParams) => [params],
  detail: (id: string) => [id]
})

export { streetKeys }
