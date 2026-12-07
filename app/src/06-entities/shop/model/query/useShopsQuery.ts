import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetShopsParams, getShops } from '../../api'
import { shopKeys } from './keys'

function useShopsQuery(params: MaybeRefOrGetter<GetShopsParams> = {}) {
  return useQuery({
    queryKey: computed(() => shopKeys.list(toValue(params)).queryKey),
    queryFn: () => getShops(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useShopsQuery }
