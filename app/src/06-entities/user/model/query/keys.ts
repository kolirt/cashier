import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetUsersParams } from '../../api'

const userKeys = createQueryKeys('user', {
  list: (params: GetUsersParams) => [params],
  detail: (id: string) => [id],
  grants: (id: string) => [id]
})

export { userKeys }
