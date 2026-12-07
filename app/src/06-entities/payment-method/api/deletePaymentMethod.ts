import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeletePaymentMethodResponse = {
  ok: true
}

async function deletePaymentMethod(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeletePaymentMethodResponse>(`/api/crm/payment-methods/${id}`, {}, { asJson: true })
}

export { deletePaymentMethod, type DeletePaymentMethodResponse }
