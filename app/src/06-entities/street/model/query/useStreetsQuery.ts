import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetStreetsParams, getStreets } from '../../api'
import { streetKeys } from './keys'

function useStreetsQuery(params: MaybeRefOrGetter<GetStreetsParams> = {}) {
  return useQuery({
    queryKey: computed(() => streetKeys.list(toValue(params)).queryKey),
    queryFn: () => getStreets(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useStreetsQuery }
