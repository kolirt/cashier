import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetKitchensParams } from '../../api'

const kitchenKeys = createQueryKeys('kitchen', {
  list: (params: GetKitchensParams) => [params],
  detail: (id: string) => [id]
})

export { kitchenKeys }
