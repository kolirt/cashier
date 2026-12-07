import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { User } from './types'

type GetUserResponse = {
  ok: true
  result: User
}

async function getUser(id: string) {
  const { get } = useHttpRequest()
  return get<GetUserResponse>(`/api/crm/users/${id}`)
}

export { getUser, type GetUserResponse }
