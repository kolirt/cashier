import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, clientsAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, clientsAccessMiddleware] }, [
    page('clients', RouteNames.Clients, () => import('@/02-pages/ui/clients/ClientsPage.vue')),
    page('clients/create', RouteNames.ClientCreate, () => import('@/02-pages/ui/clients/ClientCreatePage.vue')),
    page('clients/:id', RouteNames.ClientEdit, () => import('@/02-pages/ui/clients/ClientEditPage.vue'))
  ])
]
