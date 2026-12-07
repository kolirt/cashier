import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, promoAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, promoAccessMiddleware] }, [
    page('promotions', RouteNames.Promotions, () => import('@/02-pages/ui/promotions/PromotionsPage.vue')),
    page('promotions/create', RouteNames.PromotionCreate, () => import('@/02-pages/ui/promotions/PromotionCreatePage.vue')),
    page('promotions/:id', RouteNames.PromotionEdit, () => import('@/02-pages/ui/promotions/PromotionEditPage.vue'))
  ])
]
