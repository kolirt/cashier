import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Zone } from './types'

type GetZoneResponse = {
  ok: true
  result: Zone
}

async function getZone(id: string) {
  const { get } = useHttpRequest()
  return get<GetZoneResponse>(`/api/crm/zones/${id}`)
}

export { getZone, type GetZoneResponse }
