import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { User } from './types'

type ToggleUserActiveResponse = {
  ok: true
  result: User
}

async function toggleUserActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleUserActiveResponse>(`/api/crm/users/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleUserActive, type ToggleUserActiveResponse }
