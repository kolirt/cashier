import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getPage } from '../../api'
import { pageKeys } from './keys'

function usePageQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => pageKeys.detail(toValue(id)).queryKey),
    queryFn: () => getPage(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { usePageQuery }
