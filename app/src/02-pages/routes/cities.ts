import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, regionsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, regionsAccessMiddleware] }, [
    page('cities', RouteNames.Cities, () => import('@/02-pages/ui/cities/CitiesPage.vue')),
    page('cities/create', RouteNames.CityCreate, () => import('@/02-pages/ui/cities/CityCreatePage.vue')),
    page('cities/:id', RouteNames.CityEdit, () => import('@/02-pages/ui/cities/CityEditPage.vue'))
  ])
]
