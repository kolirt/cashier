import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetDeliveryMethodsParams, getDeliveryMethods } from '../../api'
import { deliveryMethodKeys } from './keys'

function useDeliveryMethodsQuery(params: MaybeRefOrGetter<GetDeliveryMethodsParams> = {}) {
  return useQuery({
    queryKey: computed(() => deliveryMethodKeys.list(toValue(params)).queryKey),
    queryFn: () => getDeliveryMethods(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useDeliveryMethodsQuery }
