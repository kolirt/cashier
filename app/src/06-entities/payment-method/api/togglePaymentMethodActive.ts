import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { PaymentMethod } from './types'

type TogglePaymentMethodActiveResponse = {
  ok: true
  result: PaymentMethod
}

async function togglePaymentMethodActive(id: string) {
  const { post } = useHttpRequest()
  return post<TogglePaymentMethodActiveResponse>(`/api/crm/payment-methods/${id}/toggle-active`, {}, { asJson: true })
}

export { togglePaymentMethodActive, type TogglePaymentMethodActiveResponse }
