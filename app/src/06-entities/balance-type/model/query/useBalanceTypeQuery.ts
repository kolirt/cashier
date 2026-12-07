import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getBalanceType } from '../../api'
import { balanceTypeKeys } from './keys'

function useBalanceTypeQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => balanceTypeKeys.detail(toValue(id)).queryKey),
    queryFn: () => getBalanceType(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useBalanceTypeQuery }
