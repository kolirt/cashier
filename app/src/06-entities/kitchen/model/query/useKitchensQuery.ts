import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetKitchensParams, getKitchens } from '../../api'
import { kitchenKeys } from './keys'

function useKitchensQuery(params: MaybeRefOrGetter<GetKitchensParams> = {}) {
  return useQuery({
    queryKey: computed(() => kitchenKeys.list(toValue(params)).queryKey),
    queryFn: () => getKitchens(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useKitchensQuery }
