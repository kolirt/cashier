import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetZonesParams, getZones } from '../../api'
import { zoneKeys } from './keys'

function useZonesQuery(params: MaybeRefOrGetter<GetZonesParams> = {}) {
  return useQuery({
    queryKey: computed(() => zoneKeys.list(toValue(params)).queryKey),
    queryFn: () => getZones(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useZonesQuery }
