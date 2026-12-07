import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetAggregatorMappingsParams, getAggregatorMappings } from '../../api'
import { aggregatorMappingKeys } from './keys'

function useAggregatorMappingsQuery(params: MaybeRefOrGetter<GetAggregatorMappingsParams>) {
  return useQuery({
    queryKey: computed(() => aggregatorMappingKeys.list(toValue(params)).queryKey),
    queryFn: () => getAggregatorMappings(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useAggregatorMappingsQuery }
