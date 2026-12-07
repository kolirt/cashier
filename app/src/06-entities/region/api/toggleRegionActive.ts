import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Region } from './types'

type ToggleRegionActiveResponse = {
  ok: true
  result: Region
}

async function toggleRegionActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleRegionActiveResponse>(`/api/crm/regions/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleRegionActive, type ToggleRegionActiveResponse }
