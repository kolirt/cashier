import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetClientCardParams, getClientCard } from '../../api'
import { callCenterKeys } from './keys'

// Gated by `enabled` — callers pass a phone-non-empty check so the request only
// fires once the operator has a phone number to look up (typed or from an incoming call).
function useClientCardQuery(params: MaybeRefOrGetter<GetClientCardParams>, enabled: MaybeRefOrGetter<boolean> = true) {
  return useQuery({
    queryKey: computed(() => callCenterKeys.clientCard(toValue(params)).queryKey),
    queryFn: () => getClientCard(toValue(params)),
    select: (response) => response.result,
    enabled: computed(() => toValue(enabled)),
    retry: false,
    meta: { requiresAuth: true }
  })
}

export { useClientCardQuery }
