import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getPrivat24Transactions } from '../../api'
import { cashRegisterKeys } from './keys'

// Lazily loaded (enabled toggle owned by the caller) — the caller triggers it via a
// "refresh balances" action rather than fetching eagerly on page load.
function usePrivat24TransactionsQuery(registerId: MaybeRefOrGetter<string>, enabled: MaybeRefOrGetter<boolean> = true) {
  return useQuery({
    queryKey: computed(() => cashRegisterKeys.privat24Transactions(toValue(registerId)).queryKey),
    queryFn: () => getPrivat24Transactions(toValue(registerId)),
    select: (response) => response.result,
    enabled,
    meta: { requiresAuth: true }
  })
}

export { usePrivat24TransactionsQuery }
