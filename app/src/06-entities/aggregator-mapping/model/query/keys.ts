import { createQueryKeys } from '@lukemorales/query-key-factory'

import type { GetAggregatorMappingsParams } from '../../api'

const aggregatorMappingKeys = createQueryKeys('aggregatorMapping', {
  list: (params: GetAggregatorMappingsParams) => [params]
})

const shopAggregatorSettingsKeys = createQueryKeys('shopAggregatorSettings', {
  detail: (shopId: string) => [shopId]
})

export { aggregatorMappingKeys, shopAggregatorSettingsKeys }
