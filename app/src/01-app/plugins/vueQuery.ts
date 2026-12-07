import { broadcastQueryClient } from '@tanstack/query-broadcast-client-experimental'
import { QueryClient, VueQueryPlugin } from '@tanstack/vue-query'
import type { App } from 'vue'

import { HttpAbortError } from '@/07-shared/lib/http-request'

declare module '@tanstack/vue-query' {
  interface Register {
    queryMeta: { requiresAuth?: boolean }
  }
}

interface CreateVueQueryOptions {
  ssr?: boolean
}

export function createVueQuery(options: CreateVueQueryOptions = {}) {
  const queryClient = new QueryClient({
    defaultOptions: {
      queries: {
        gcTime: 5 * 60 * 1000,
        staleTime: 30 * 1000,
        throwOnError: (error) => error instanceof HttpAbortError,
        retry: (failureCount, error) => {
          if (error instanceof HttpAbortError) return false
          return failureCount < 3
        }
      }
    }
  })

  // Cross-tab cache sync — client only.
  if (!options.ssr) {
    broadcastQueryClient({ queryClient, broadcastChannel: 'cashier' })
  }

  return {
    queryClient,
    install(app: App) {
      app.use(VueQueryPlugin, { queryClient })
    }
  }
}
