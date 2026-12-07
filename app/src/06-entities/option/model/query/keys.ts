import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetOptionsParams } from '../../api'

const optionKeys = createQueryKeys('option', {
  list: (params: GetOptionsParams) => [params],
  detail: (id: string) => [id]
})

export { optionKeys }
