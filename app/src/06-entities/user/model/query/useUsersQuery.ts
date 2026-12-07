import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetUsersParams, getUsers } from '../../api'
import { userKeys } from './keys'

// Paginated users list. keepPreviousData keeps the table stable while a new page loads.
function useUsersQuery(params: MaybeRefOrGetter<GetUsersParams>) {
  return useQuery({
    queryKey: computed(() => userKeys.list(toValue(params)).queryKey),
    queryFn: () => getUsers(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useUsersQuery }
