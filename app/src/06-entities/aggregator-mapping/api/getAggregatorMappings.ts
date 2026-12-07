import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Aggregator, AggregatorMapping } from './types'

type GetAggregatorMappingsParams = {
  aggregator: Aggregator
  shop_id: string
}

type GetAggregatorMappingsResponse = {
  ok: true
  result: {
    items: AggregatorMapping[]
  }
}

async function getAggregatorMappings(params: GetAggregatorMappingsParams) {
  const { get } = useHttpRequest()
  return get<GetAggregatorMappingsResponse>('/api/crm/aggregator-mappings', params)
}

export { getAggregatorMappings, type GetAggregatorMappingsParams, type GetAggregatorMappingsResponse }
