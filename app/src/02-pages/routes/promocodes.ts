import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, promoAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, promoAccessMiddleware] }, [
    page('promocodes', RouteNames.Promocodes, () => import('@/02-pages/ui/promocodes/PromocodesPage.vue')),
    page('promocodes/create', RouteNames.PromocodeCreate, () => import('@/02-pages/ui/promocodes/PromocodeCreatePage.vue')),
    page('promocodes/:id', RouteNames.PromocodeEdit, () => import('@/02-pages/ui/promocodes/PromocodeEditPage.vue'))
  ])
]
