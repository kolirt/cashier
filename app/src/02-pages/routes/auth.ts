import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { guestMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Auth, middleware: [guestMiddleware] }, [
    page('login', RouteNames.Login, () => import('@/02-pages/ui/auth/LoginPage.vue'))
  ])
]
