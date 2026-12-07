import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Street } from './types'

type GetStreetResponse = {
  ok: true
  result: Street
}

async function getStreet(id: string) {
  const { get } = useHttpRequest()
  return get<GetStreetResponse>(`/api/crm/streets/${id}`)
}

export { getStreet, type GetStreetResponse }
