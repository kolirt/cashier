import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetCategoriesParams } from '../../api'

const categoryKeys = createQueryKeys('category', {
  list: (params: GetCategoriesParams) => [params],
  detail: (id: string) => [id]
})

export { categoryKeys }
