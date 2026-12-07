import { can, ensureSessionUser } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Gate the loyalty section: requires the `loyalty.view` grant (admin passes implicitly).
const middleware: Middleware = async () => {
  await ensureSessionUser()

  if (!can('loyalty', 'view')) {
    return { name: RouteNames.Dashboard }
  }
}

export { middleware }
