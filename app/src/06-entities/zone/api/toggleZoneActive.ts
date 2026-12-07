import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Zone } from './types'

type ToggleZoneActiveResponse = {
  ok: true
  result: Zone
}

async function toggleZoneActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleZoneActiveResponse>(`/api/crm/zones/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleZoneActive, type ToggleZoneActiveResponse }
