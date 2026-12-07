import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetCitiesParams, getCities } from '../../api'
import { cityKeys } from './keys'

function useCitiesQuery(params: MaybeRefOrGetter<GetCitiesParams> = {}) {
  return useQuery({
    queryKey: computed(() => cityKeys.list(toValue(params)).queryKey),
    queryFn: () => getCities(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useCitiesQuery }
