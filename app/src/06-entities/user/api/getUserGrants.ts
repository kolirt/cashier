import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { UserGrant } from './types'

type GetUserGrantsResponse = {
  ok: true
  result: {
    grants: UserGrant[]
  }
}

async function getUserGrants(id: string) {
  const { get } = useHttpRequest()
  return get<GetUserGrantsResponse>(`/api/crm/users/${id}/grants`)
}

export { getUserGrants, type GetUserGrantsResponse }
