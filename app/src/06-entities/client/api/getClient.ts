import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { ClientDetail } from './types'

type GetClientResponse = {
  ok: true
  result: ClientDetail
}

async function getClient(id: string) {
  const { get } = useHttpRequest()
  return get<GetClientResponse>(`/api/crm/clients/${id}`)
}

export { getClient, type GetClientResponse }
