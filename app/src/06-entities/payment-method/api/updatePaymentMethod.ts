import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { PaymentMethod, PaymentMethodType, WayforpayConfigWrite } from './types'

type UpdatePaymentMethodPayload = {
  name: Record<string, string>
  type: PaymentMethodType
  checkbox_payment_type: string
  wayforpay_config?: WayforpayConfigWrite | null
  sort_order?: number
}

type UpdatePaymentMethodOptions = {
  form?: ValidationFormSink
}

type UpdatePaymentMethodResponse = {
  ok: true
  result: PaymentMethod
}

async function updatePaymentMethod(id: string, payload: UpdatePaymentMethodPayload, options: UpdatePaymentMethodOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdatePaymentMethodResponse>(`/api/crm/payment-methods/${id}`, payload, { asJson: true, form: options.form })
}

export { updatePaymentMethod, type UpdatePaymentMethodOptions, type UpdatePaymentMethodPayload, type UpdatePaymentMethodResponse }
