import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, kitchensAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, kitchensAccessMiddleware] }, [
    page('kitchens', RouteNames.Kitchens, () => import('@/02-pages/ui/kitchens/KitchensPage.vue')),
    page('kitchens/create', RouteNames.KitchenCreate, () => import('@/02-pages/ui/kitchens/KitchenCreatePage.vue')),
    page('kitchens/:id', RouteNames.KitchenEdit, () => import('@/02-pages/ui/kitchens/KitchenEditPage.vue'))
  ])
]
