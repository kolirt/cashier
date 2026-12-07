import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getTag } from '../../api'
import { tagKeys } from './keys'

function useTagQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => tagKeys.detail(toValue(id)).queryKey),
    queryFn: () => getTag(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useTagQuery }
