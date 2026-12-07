import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, callCenterAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, callCenterAccessMiddleware] }, [
    page('call-center', RouteNames.CallCenter, () => import('@/02-pages/ui/call-center/CallCenterPage.vue'))
  ])
]
