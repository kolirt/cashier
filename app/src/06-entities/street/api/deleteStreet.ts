import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteStreetResponse = {
  ok: true
}

async function deleteStreet(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteStreetResponse>(`/api/crm/streets/${id}`, {}, { asJson: true })
}

export { deleteStreet, type DeleteStreetResponse }
