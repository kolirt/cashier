import { computed } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { me as meApi } from '../../api'
import { setSessionUser, useSessionStore } from '../store'
import { sessionKeys } from './keys'

// Current authenticated user. Gated by auth (enabled) and tagged for eviction (meta).
// The fetched user is mirrored into the session store so `can()` works everywhere.
function useMeQuery() {
  const session = useSessionStore()

  return useQuery({
    queryKey: sessionKeys.me.queryKey,
    queryFn: async () => {
      const response = await meApi()
      setSessionUser(response.result)
      return response
    },
    select: (response) => response.result,
    enabled: computed(() => session.isAuthenticated.value),
    retry: false,
    meta: { requiresAuth: true },
    staleTime: 30 * 1000,
    gcTime: 5 * 60 * 1000
  })
}

export { useMeQuery }
