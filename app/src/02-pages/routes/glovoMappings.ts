import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, settingsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, settingsAccessMiddleware] }, [
    page('glovo-mappings', RouteNames.GlovoMappings, () => import('@/02-pages/ui/glovo-mappings/GlovoMappingsPage.vue'))
  ])
]
