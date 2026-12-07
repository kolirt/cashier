import type { QueryClient } from '@tanstack/vue-query'

import { clearAuthenticated, isAuthQuery } from '@/06-entities/session'

import { setNotificationHandler, setUnauthorizedHandler } from '@/07-shared/lib/http-request'
import { useToast } from '@/07-shared/lib/toast'

// Register the http-request singletons once at boot, where the QueryClient is available.
export function initHttpRequest(queryClient: QueryClient): void {
  const toast = useToast()

  setNotificationHandler((type, message) => {
    const text = Array.isArray(message) ? message.join(' ') : message
    if (type === 'success') {
      toast.success(text)
    } else {
      toast.error(text)
    }
  })

  // Auto-logout on 401 — identical cleanup to a manual logout.
  setUnauthorizedHandler(() => {
    clearAuthenticated()
    queryClient.removeQueries({ predicate: isAuthQuery })
  })
}
