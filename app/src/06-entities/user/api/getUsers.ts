import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { User, UsersListMeta } from './types'

type GetUsersParams = {
  page?: number
  perPage?: number
  search?: string
}

type GetUsersResponse = {
  ok: true
  result: {
    items: User[]
    meta: UsersListMeta
  }
}

async function getUsers(params: GetUsersParams = {}) {
  const { get } = useHttpRequest()
  return get<GetUsersResponse>('/api/crm/users', params)
}

export { getUsers, type GetUsersParams, type GetUsersResponse }
