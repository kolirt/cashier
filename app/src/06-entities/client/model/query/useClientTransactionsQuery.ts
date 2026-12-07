import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetClientTransactionsParams, getClientTransactions } from '../../api'
import { clientKeys } from './keys'

function useClientTransactionsQuery(id: MaybeRefOrGetter<string>, params: MaybeRefOrGetter<GetClientTransactionsParams> = {}) {
  return useQuery({
    queryKey: computed(() => clientKeys.transactions(toValue(id), toValue(params)).queryKey),
    queryFn: () => getClientTransactions(toValue(id), toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useClientTransactionsQuery }
