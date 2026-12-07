import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { DeliveryMethod } from './types'

type ToggleDeliveryMethodActiveResponse = {
  ok: true
  result: DeliveryMethod
}

async function toggleDeliveryMethodActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleDeliveryMethodActiveResponse>(`/api/crm/delivery-methods/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleDeliveryMethodActive, type ToggleDeliveryMethodActiveResponse }
