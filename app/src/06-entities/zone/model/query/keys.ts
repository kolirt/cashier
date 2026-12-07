import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetZonesParams } from '../../api'

const zoneKeys = createQueryKeys('zone', {
  list: (params: GetZonesParams) => [params],
  detail: (id: string) => [id]
})

export { zoneKeys }
