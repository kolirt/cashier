import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { City } from './types'

type GetCityResponse = {
  ok: true
  result: City
}

async function getCity(id: string) {
  const { get } = useHttpRequest()
  return get<GetCityResponse>(`/api/crm/cities/${id}`)
}

export { getCity, type GetCityResponse }
