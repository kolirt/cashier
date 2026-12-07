import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteBalanceTypeResponse = {
  ok: true
}

async function deleteBalanceType(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteBalanceTypeResponse>(`/api/crm/balance-types/${id}`, {}, { asJson: true })
}

export { deleteBalanceType, type DeleteBalanceTypeResponse }
