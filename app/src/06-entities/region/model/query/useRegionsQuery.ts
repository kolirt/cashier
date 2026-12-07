import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetRegionsParams, getRegions } from '../../api'
import { regionKeys } from './keys'

function useRegionsQuery(params: MaybeRefOrGetter<GetRegionsParams> = {}) {
  return useQuery({
    queryKey: computed(() => regionKeys.list(toValue(params)).queryKey),
    queryFn: () => getRegions(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useRegionsQuery }
