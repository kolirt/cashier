import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, contentAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, contentAccessMiddleware] }, [
    page('pages', RouteNames.Pages, () => import('@/02-pages/ui/pages/PagesPage.vue')),
    page('pages/create', RouteNames.PageCreate, () => import('@/02-pages/ui/pages/PageCreatePage.vue')),
    page('pages/:id', RouteNames.PageEdit, () => import('@/02-pages/ui/pages/PageEditPage.vue'))
  ])
]
