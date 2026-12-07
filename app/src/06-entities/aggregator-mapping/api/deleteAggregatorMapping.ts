import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteAggregatorMappingResponse = {
  ok: true
}

async function deleteAggregatorMapping(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteAggregatorMappingResponse>(`/api/crm/aggregator-mappings/${id}`, {}, { asJson: true })
}

export { deleteAggregatorMapping, type DeleteAggregatorMappingResponse }
