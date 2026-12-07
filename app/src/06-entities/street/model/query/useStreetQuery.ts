import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getStreet } from '../../api'
import { streetKeys } from './keys'

function useStreetQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => streetKeys.detail(toValue(id)).queryKey),
    queryFn: () => getStreet(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useStreetQuery }
