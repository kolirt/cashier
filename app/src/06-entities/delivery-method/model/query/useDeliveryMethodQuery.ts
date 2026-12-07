import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getDeliveryMethod } from '../../api'
import { deliveryMethodKeys } from './keys'

function useDeliveryMethodQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => deliveryMethodKeys.detail(toValue(id)).queryKey),
    queryFn: () => getDeliveryMethod(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useDeliveryMethodQuery }
