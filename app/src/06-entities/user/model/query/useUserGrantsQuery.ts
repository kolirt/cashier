import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getUserGrants } from '../../api'
import { userKeys } from './keys'

function useUserGrantsQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => userKeys.grants(toValue(id)).queryKey),
    queryFn: () => getUserGrants(toValue(id)),
    select: (response) => response.result.grants,
    meta: { requiresAuth: true }
  })
}

export { useUserGrantsQuery }
