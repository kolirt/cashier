import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, fiscalAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, fiscalAccessMiddleware] }, [
    page(
      'fiscal-conditions',
      RouteNames.FiscalConditions,
      () => import('@/02-pages/ui/fiscal-conditions/FiscalConditionsPage.vue')
    ),
    page(
      'fiscal-conditions/create',
      RouteNames.FiscalConditionCreate,
      () => import('@/02-pages/ui/fiscal-conditions/FiscalConditionCreatePage.vue')
    ),
    page(
      'fiscal-conditions/:id',
      RouteNames.FiscalConditionEdit,
      () => import('@/02-pages/ui/fiscal-conditions/FiscalConditionEditPage.vue')
    )
  ])
]
