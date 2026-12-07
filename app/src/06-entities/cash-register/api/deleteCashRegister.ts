import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteCashRegisterResponse = {
  ok: true
}

async function deleteCashRegister(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteCashRegisterResponse>(`/api/crm/cash-registers/${id}`, {}, { asJson: true })
}

export { deleteCashRegister, type DeleteCashRegisterResponse }
