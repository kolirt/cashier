import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Client } from './types'

type ToggleClientActiveResponse = {
  ok: true
  result: Client
}

async function toggleClientActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleClientActiveResponse>(`/api/crm/clients/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleClientActive, type ToggleClientActiveResponse }
