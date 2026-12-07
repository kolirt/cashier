import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getClient } from '../../api'
import { clientKeys } from './keys'

type UseClientQueryOptions = {
  enabled?: MaybeRefOrGetter<boolean>
}

function useClientQuery(id: MaybeRefOrGetter<string>, options: UseClientQueryOptions = {}) {
  return useQuery({
    queryKey: computed(() => clientKeys.detail(toValue(id)).queryKey),
    queryFn: () => getClient(toValue(id)),
    select: (response) => response.result,
    enabled: computed(() => (options.enabled === undefined ? true : toValue(options.enabled))),
    meta: { requiresAuth: true }
  })
}

export { useClientQuery }
