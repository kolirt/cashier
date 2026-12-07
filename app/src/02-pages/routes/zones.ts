import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, zonesAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, zonesAccessMiddleware] }, [
    page('zones', RouteNames.Zones, () => import('@/02-pages/ui/zones/ZonesPage.vue')),
    page('zones/create', RouteNames.ZoneCreate, () => import('@/02-pages/ui/zones/ZoneCreatePage.vue')),
    page('zones/:id', RouteNames.ZoneEdit, () => import('@/02-pages/ui/zones/ZoneEditPage.vue'))
  ])
]
