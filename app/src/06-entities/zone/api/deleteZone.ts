import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteZoneResponse = {
  ok: true
}

async function deleteZone(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteZoneResponse>(`/api/crm/zones/${id}`, {}, { asJson: true })
}

export { deleteZone, type DeleteZoneResponse }
