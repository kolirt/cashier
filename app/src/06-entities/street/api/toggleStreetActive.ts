import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Street } from './types'

type ToggleStreetActiveResponse = {
  ok: true
  result: Street
}

async function toggleStreetActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleStreetActiveResponse>(`/api/crm/streets/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleStreetActive, type ToggleStreetActiveResponse }
