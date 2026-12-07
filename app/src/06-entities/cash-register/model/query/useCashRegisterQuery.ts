import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getCashRegister } from '../../api'
import { cashRegisterKeys } from './keys'

function useCashRegisterQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => cashRegisterKeys.detail(toValue(id)).queryKey),
    queryFn: () => getCashRegister(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useCashRegisterQuery }
