import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getPaymentMethod } from '../../api'
import { paymentMethodKeys } from './keys'

function usePaymentMethodQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => paymentMethodKeys.detail(toValue(id)).queryKey),
    queryFn: () => getPaymentMethod(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { usePaymentMethodQuery }
