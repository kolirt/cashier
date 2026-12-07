import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import { authMiddleware, usersAccessMiddleware } from '../middlewares'
import { group, page } from '../utils'

export default [
  ...group({ layout: Layouts.Default, middleware: [authMiddleware, usersAccessMiddleware] }, [
    page('users', RouteNames.Users, () => import('@/02-pages/ui/users/UsersPage.vue')),
    page('users/create', RouteNames.UserCreate, () => import('@/02-pages/ui/users/UserCreatePage.vue')),
    page('users/:id', RouteNames.UserEdit, () => import('@/02-pages/ui/users/UserEditPage.vue'))
  ])
]
