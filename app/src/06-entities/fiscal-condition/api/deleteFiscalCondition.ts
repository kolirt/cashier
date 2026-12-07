import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteFiscalConditionResponse = {
  ok: true
}

async function deleteFiscalCondition(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteFiscalConditionResponse>(`/api/crm/fiscal-conditions/${id}`, {}, { asJson: true })
}

export { deleteFiscalCondition, type DeleteFiscalConditionResponse }
