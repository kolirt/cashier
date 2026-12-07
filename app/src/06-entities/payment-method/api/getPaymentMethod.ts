import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { PaymentMethod } from './types'

type GetPaymentMethodResponse = {
  ok: true
  result: PaymentMethod
}

async function getPaymentMethod(id: string) {
  const { get } = useHttpRequest()
  return get<GetPaymentMethodResponse>(`/api/crm/payment-methods/${id}`)
}

export { getPaymentMethod, type GetPaymentMethodResponse }
