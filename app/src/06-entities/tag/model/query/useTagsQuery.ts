import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetTagsParams, getTags } from '../../api'
import { tagKeys } from './keys'

function useTagsQuery(params: MaybeRefOrGetter<GetTagsParams> = {}) {
  return useQuery({
    queryKey: computed(() => tagKeys.list(toValue(params)).queryKey),
    queryFn: () => getTags(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useTagsQuery }
