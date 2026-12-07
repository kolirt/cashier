import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, deliveryMethodsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, deliveryMethodsAccessMiddleware] }, [
    page('delivery-methods', RouteNames.DeliveryMethods, () => import('@/02-pages/ui/delivery-methods/DeliveryMethodsPage.vue')),
    page('delivery-methods/create', RouteNames.DeliveryMethodCreate, () => import('@/02-pages/ui/delivery-methods/DeliveryMethodCreatePage.vue')),
    page('delivery-methods/:id', RouteNames.DeliveryMethodEdit, () => import('@/02-pages/ui/delivery-methods/DeliveryMethodEditPage.vue'))
  ])
]
