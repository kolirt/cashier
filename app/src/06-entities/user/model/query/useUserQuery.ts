import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getUser } from '../../api'
import { userKeys } from './keys'

function useUserQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => userKeys.detail(toValue(id)).queryKey),
    queryFn: () => getUser(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useUserQuery }
