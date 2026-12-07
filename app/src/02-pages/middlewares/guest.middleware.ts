import { useSessionStore } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Keep authenticated users away from guest-only pages (e.g. login) → send to dashboard.
const middleware: Middleware = () => {
  const { isAuthenticated } = useSessionStore()

  if (isAuthenticated.value) {
    return { name: RouteNames.Dashboard }
  }
}

export { middleware }
