import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Kitchen } from './types'

type ToggleKitchenActiveResponse = {
  ok: true
  result: Kitchen
}

async function toggleKitchenActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleKitchenActiveResponse>(`/api/crm/kitchens/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleKitchenActive, type ToggleKitchenActiveResponse }
