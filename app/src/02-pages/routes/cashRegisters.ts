import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, fiscalAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, fiscalAccessMiddleware] }, [
    page('cash-registers', RouteNames.CashRegisters, () => import('@/02-pages/ui/cash-registers/CashRegistersPage.vue')),
    page(
      'cash-registers/create',
      RouteNames.CashRegisterCreate,
      () => import('@/02-pages/ui/cash-registers/CashRegisterCreatePage.vue')
    ),
    page(
      'cash-registers/:id',
      RouteNames.CashRegisterEdit,
      () => import('@/02-pages/ui/cash-registers/CashRegisterEditPage.vue')
    )
  ])
]
