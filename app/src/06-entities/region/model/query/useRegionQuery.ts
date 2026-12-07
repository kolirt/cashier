import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getRegion } from '../../api'
import { regionKeys } from './keys'

function useRegionQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => regionKeys.detail(toValue(id)).queryKey),
    queryFn: () => getRegion(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useRegionQuery }
