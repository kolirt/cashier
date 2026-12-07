import { can, ensureSessionUser } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Gate the delivery-methods section: requires the `delivery-methods.view` grant (admin passes implicitly).
const middleware: Middleware = async () => {
  await ensureSessionUser()

  if (!can('delivery-methods', 'view')) {
    return { name: RouteNames.Dashboard }
  }
}

export { middleware }
