import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetPagesParams } from '../../api'

const pageKeys = createQueryKeys('page', {
  list: (params: GetPagesParams) => [params],
  detail: (id: string) => [id]
})

export { pageKeys }
