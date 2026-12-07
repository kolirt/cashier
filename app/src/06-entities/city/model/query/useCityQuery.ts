import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getCity } from '../../api'
import { cityKeys } from './keys'

function useCityQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => cityKeys.detail(toValue(id)).queryKey),
    queryFn: () => getCity(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useCityQuery }
