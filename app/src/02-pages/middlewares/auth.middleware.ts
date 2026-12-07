import { useSessionStore } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Block unauthenticated access → redirect to login.
const middleware: Middleware = () => {
  const { isAuthenticated } = useSessionStore()

  if (!isAuthenticated.value) {
    return { name: RouteNames.Login }
  }
}

export { middleware }
