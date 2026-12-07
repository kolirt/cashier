import { can, ensureSessionUser } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Gate the content section: requires the `content.view` grant (admin passes implicitly).
const middleware: Middleware = async () => {
  await ensureSessionUser()

  if (!can('content', 'view')) {
    return { name: RouteNames.Dashboard }
  }
}

export { middleware }
