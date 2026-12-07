import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, paymentMethodsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, paymentMethodsAccessMiddleware] }, [
    page('payment-methods', RouteNames.PaymentMethods, () => import('@/02-pages/ui/payment-methods/PaymentMethodsPage.vue')),
    page('payment-methods/create', RouteNames.PaymentMethodCreate, () => import('@/02-pages/ui/payment-methods/PaymentMethodCreatePage.vue')),
    page('payment-methods/:id', RouteNames.PaymentMethodEdit, () => import('@/02-pages/ui/payment-methods/PaymentMethodEditPage.vue'))
  ])
]
