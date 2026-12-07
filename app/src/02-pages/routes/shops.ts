import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, shopsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, shopsAccessMiddleware] }, [
    page('shops', RouteNames.Shops, () => import('@/02-pages/ui/shops/ShopsPage.vue')),
    page('shops/create', RouteNames.ShopCreate, () => import('@/02-pages/ui/shops/ShopCreatePage.vue')),
    page('shops/:id', RouteNames.ShopEdit, () => import('@/02-pages/ui/shops/ShopEditPage.vue'))
  ])
]
