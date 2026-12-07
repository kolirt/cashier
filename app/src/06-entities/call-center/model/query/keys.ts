import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetClientCardParams } from '../../api'

const callCenterKeys = createQueryKeys('callCenter', {
  clientCard: (params: GetClientCardParams) => [params]
})

export { callCenterKeys }
