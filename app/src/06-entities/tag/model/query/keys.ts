import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetTagsParams } from '../../api'

const tagKeys = createQueryKeys('tag', {
  list: (params: GetTagsParams) => [params],
  detail: (id: string) => [id]
})

export { tagKeys }
