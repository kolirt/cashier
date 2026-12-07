import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetCashRegistersParams, getCashRegisters } from '../../api'
import { cashRegisterKeys } from './keys'

function useCashRegistersQuery(params: MaybeRefOrGetter<GetCashRegistersParams> = {}) {
  return useQuery({
    queryKey: computed(() => cashRegisterKeys.list(toValue(params)).queryKey),
    queryFn: () => getCashRegisters(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useCashRegistersQuery }
