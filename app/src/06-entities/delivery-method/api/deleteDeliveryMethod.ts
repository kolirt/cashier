import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteDeliveryMethodResponse = {
  ok: true
}

async function deleteDeliveryMethod(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteDeliveryMethodResponse>(`/api/crm/delivery-methods/${id}`, {}, { asJson: true })
}

export { deleteDeliveryMethod, type DeleteDeliveryMethodResponse }
