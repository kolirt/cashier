import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, catalogAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, catalogAccessMiddleware] }, [
    page('options', RouteNames.CatalogOptions, () => import('@/02-pages/ui/options/OptionsPage.vue')),
    page('options/create', RouteNames.CatalogOptionCreate, () => import('@/02-pages/ui/options/OptionCreatePage.vue')),
    page('options/:id', RouteNames.CatalogOptionEdit, () => import('@/02-pages/ui/options/OptionEditPage.vue'))
  ])
]
