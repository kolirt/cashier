import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteCityResponse = {
  ok: true
}

async function deleteCity(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteCityResponse>(`/api/crm/cities/${id}`, {}, { asJson: true })
}

export { deleteCity, type DeleteCityResponse }
