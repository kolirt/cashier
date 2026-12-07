import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { UserGrant } from './types'

type UpdateUserGrantsPayload = {
  grants: UserGrant[]
}

type UpdateUserGrantsResponse = {
  ok: true
  result: {
    grants: UserGrant[]
  }
}

// Full replacement of the user's grants. Must go as REAL JSON PUT: the backend
// requires the `grants` key to be `present` even when the array is empty, which
// multipart/FormData cannot express (and `_method` tunneling is FormData-only).
async function updateUserGrants(id: string, payload: UpdateUserGrantsPayload) {
  const { put } = useHttpRequest()
  return put<UpdateUserGrantsResponse>(`/api/crm/users/${id}/grants`, payload, { asJson: true })
}

export { updateUserGrants, type UpdateUserGrantsPayload, type UpdateUserGrantsResponse }
