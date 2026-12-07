import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetIngredientsParams } from '../../api'

const ingredientKeys = createQueryKeys('ingredient', {
  list: (params: GetIngredientsParams) => [params],
  detail: (id: string) => [id]
})

export { ingredientKeys }
