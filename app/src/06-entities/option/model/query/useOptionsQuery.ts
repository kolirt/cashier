import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetOptionsParams, getOptions } from '../../api'
import { optionKeys } from './keys'

function useOptionsQuery(params: MaybeRefOrGetter<GetOptionsParams> = {}) {
  return useQuery({
    queryKey: computed(() => optionKeys.list(toValue(params)).queryKey),
    queryFn: () => getOptions(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useOptionsQuery }
