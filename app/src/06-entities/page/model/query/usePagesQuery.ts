import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetPagesParams, getPages } from '../../api'
import { pageKeys } from './keys'

function usePagesQuery(params: MaybeRefOrGetter<GetPagesParams> = {}) {
  return useQuery({
    queryKey: computed(() => pageKeys.list(toValue(params)).queryKey),
    queryFn: () => getPages(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { usePagesQuery }
