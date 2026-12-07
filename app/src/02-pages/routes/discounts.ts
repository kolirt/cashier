import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, promoAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, promoAccessMiddleware] }, [
    page('discounts', RouteNames.Discounts, () => import('@/02-pages/ui/discounts/DiscountsPage.vue')),
    page('discounts/create', RouteNames.DiscountCreate, () => import('@/02-pages/ui/discounts/DiscountCreatePage.vue')),
    page('discounts/:id', RouteNames.DiscountEdit, () => import('@/02-pages/ui/discounts/DiscountEditPage.vue'))
  ])
]
