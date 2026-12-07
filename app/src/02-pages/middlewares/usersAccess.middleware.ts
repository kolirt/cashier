import { can, ensureSessionUser } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Gate the users section: requires the `users.view` grant (admin passes implicitly).
// ensureSessionUser() loads `me` on a hard reload before the check runs.
const middleware: Middleware = async () => {
  await ensureSessionUser()

  if (!can('users', 'view')) {
    return { name: RouteNames.Dashboard }
  }
}

export { middleware }
