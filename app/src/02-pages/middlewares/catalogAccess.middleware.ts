import { can, ensureSessionUser } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Gate the catalog section: requires the `catalog.view` grant (admin passes implicitly).
const middleware: Middleware = async () => {
  await ensureSessionUser()

  if (!can('catalog', 'view')) {
    return { name: RouteNames.Dashboard }
  }
}

export { middleware }
