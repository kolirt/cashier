import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { ordersAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [ordersAccessMiddleware] }, [
    page('orders', RouteNames.Orders, () => import('@/02-pages/ui/orders/OrdersPage.vue')),
    page('orders/:id', RouteNames.OrderView, () => import('@/02-pages/ui/orders/OrderViewPage.vue'))
  ])
]
