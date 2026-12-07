import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getPrivat24Balances } from '../../api'
import { cashRegisterKeys } from './keys'

// Lazily loaded (enabled toggle owned by the caller) — the caller triggers it via a
// "refresh balances" action rather than fetching eagerly on page load.
function usePrivat24BalancesQuery(registerId: MaybeRefOrGetter<string>, enabled: MaybeRefOrGetter<boolean> = true) {
  return useQuery({
    queryKey: computed(() => cashRegisterKeys.privat24Balances(toValue(registerId)).queryKey),
    queryFn: () => getPrivat24Balances(toValue(registerId)),
    select: (response) => response.result,
    enabled,
    meta: { requiresAuth: true }
  })
}

export { usePrivat24BalancesQuery }
