import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware] }, [
    page('', RouteNames.Dashboard, () => import('@/02-pages/ui/DashboardPage.vue'))
  ])
]
