import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { User } from './types'

type MeResponse = {
  ok: true
  result: User
}

async function me() {
  const { get } = useHttpRequest()
  return get<MeResponse>('/api/crm/auth/me')
}

export { me, type MeResponse }
