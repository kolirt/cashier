import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getZone } from '../../api'
import { zoneKeys } from './keys'

function useZoneQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => zoneKeys.detail(toValue(id)).queryKey),
    queryFn: () => getZone(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useZoneQuery }
