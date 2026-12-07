import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, regionsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, regionsAccessMiddleware] }, [
    page('streets', RouteNames.Streets, () => import('@/02-pages/ui/streets/StreetsPage.vue')),
    page('streets/create', RouteNames.StreetCreate, () => import('@/02-pages/ui/streets/StreetCreatePage.vue')),
    page('streets/:id', RouteNames.StreetEdit, () => import('@/02-pages/ui/streets/StreetEditPage.vue'))
  ])
]
