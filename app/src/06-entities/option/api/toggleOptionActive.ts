import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { CatalogOption } from './types'

type ToggleOptionActiveResponse = {
  ok: true
  result: CatalogOption
}

async function toggleOptionActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleOptionActiveResponse>(`/api/crm/options/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleOptionActive, type ToggleOptionActiveResponse }
