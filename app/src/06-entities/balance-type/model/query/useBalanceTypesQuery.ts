import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetBalanceTypesParams, getBalanceTypes } from '../../api'
import { balanceTypeKeys } from './keys'

function useBalanceTypesQuery(params: MaybeRefOrGetter<GetBalanceTypesParams> = {}) {
  return useQuery({
    queryKey: computed(() => balanceTypeKeys.list(toValue(params)).queryKey),
    queryFn: () => getBalanceTypes(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useBalanceTypesQuery }
