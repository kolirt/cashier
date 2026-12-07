import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { City } from './types'

type ToggleCityActiveResponse = {
  ok: true
  result: City
}

async function toggleCityActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleCityActiveResponse>(`/api/crm/cities/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleCityActive, type ToggleCityActiveResponse }
