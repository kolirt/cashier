import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetPaymentMethodsParams, getPaymentMethods } from '../../api'
import { paymentMethodKeys } from './keys'

function usePaymentMethodsQuery(params: MaybeRefOrGetter<GetPaymentMethodsParams> = {}) {
  return useQuery({
    queryKey: computed(() => paymentMethodKeys.list(toValue(params)).queryKey),
    queryFn: () => getPaymentMethods(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { usePaymentMethodsQuery }
