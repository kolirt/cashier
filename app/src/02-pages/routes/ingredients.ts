import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, catalogAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, catalogAccessMiddleware] }, [
    page('ingredients', RouteNames.Ingredients, () => import('@/02-pages/ui/ingredients/IngredientsPage.vue')),
    page('ingredients/create', RouteNames.IngredientCreate, () => import('@/02-pages/ui/ingredients/IngredientCreatePage.vue')),
    page('ingredients/:id', RouteNames.IngredientEdit, () => import('@/02-pages/ui/ingredients/IngredientEditPage.vue'))
  ])
]
