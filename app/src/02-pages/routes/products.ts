import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, catalogAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, catalogAccessMiddleware] }, [
    page('products', RouteNames.Products, () => import('@/02-pages/ui/products/ProductsPage.vue')),
    page('products/create', RouteNames.ProductCreate, () => import('@/02-pages/ui/products/ProductCreatePage.vue')),
    page('products/:id', RouteNames.ProductEdit, () => import('@/02-pages/ui/products/ProductEditPage.vue'))
  ])
]
