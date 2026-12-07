import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, regionsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, regionsAccessMiddleware] }, [
    page('regions', RouteNames.Regions, () => import('@/02-pages/ui/regions/RegionsPage.vue')),
    page('regions/create', RouteNames.RegionCreate, () => import('@/02-pages/ui/regions/RegionCreatePage.vue')),
    page('regions/:id', RouteNames.RegionEdit, () => import('@/02-pages/ui/regions/RegionEditPage.vue'))
  ])
]
