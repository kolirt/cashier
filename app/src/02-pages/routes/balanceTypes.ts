import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, loyaltyAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, loyaltyAccessMiddleware] }, [
    page('balance-types', RouteNames.BalanceTypes, () => import('@/02-pages/ui/balance-types/BalanceTypesPage.vue')),
    page(
      'balance-types/create',
      RouteNames.BalanceTypeCreate,
      () => import('@/02-pages/ui/balance-types/BalanceTypeCreatePage.vue')
    ),
    page(
      'balance-types/:id',
      RouteNames.BalanceTypeEdit,
      () => import('@/02-pages/ui/balance-types/BalanceTypeEditPage.vue')
    )
  ])
]
