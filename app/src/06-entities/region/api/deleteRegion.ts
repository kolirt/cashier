import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteRegionResponse = {
  ok: true
}

async function deleteRegion(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteRegionResponse>(`/api/crm/regions/${id}`, {}, { asJson: true })
}

export { deleteRegion, type DeleteRegionResponse }
