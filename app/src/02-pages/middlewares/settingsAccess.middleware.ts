import { can, ensureSessionUser } from '@/06-entities/session'

import { RouteNames } from '@/07-shared/config'

import type { Middleware } from '../types'

// Gate the integrations/settings section: requires the `settings.view` grant (admin passes implicitly).
const middleware: Middleware = async () => {
  await ensureSessionUser()

  if (!can('settings', 'view')) {
    return { name: RouteNames.Dashboard }
  }
}

export { middleware }
