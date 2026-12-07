import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, catalogAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, catalogAccessMiddleware] }, [
    page('categories', RouteNames.Categories, () => import('@/02-pages/ui/categories/CategoriesPage.vue')),
    page('categories/create', RouteNames.CategoryCreate, () => import('@/02-pages/ui/categories/CategoryCreatePage.vue')),
    page('categories/:id', RouteNames.CategoryEdit, () => import('@/02-pages/ui/categories/CategoryEditPage.vue'))
  ])
]
