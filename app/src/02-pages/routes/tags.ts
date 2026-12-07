import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, catalogAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, catalogAccessMiddleware] }, [
    page('tags', RouteNames.Tags, () => import('@/02-pages/ui/tags/TagsPage.vue')),
    page('tags/create', RouteNames.TagCreate, () => import('@/02-pages/ui/tags/TagCreatePage.vue')),
    page('tags/:id', RouteNames.TagEdit, () => import('@/02-pages/ui/tags/TagEditPage.vue'))
  ])
]
