import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { PaymentMethod, PaymentMethodType, WayforpayConfigWrite } from './types'

type CreatePaymentMethodPayload = {
  region_id: string
  name: Record<string, string>
  type: PaymentMethodType
  checkbox_payment_type: string
  wayforpay_config?: WayforpayConfigWrite | null
  is_active?: boolean
  sort_order?: number
}

type CreatePaymentMethodOptions = {
  form?: ValidationFormSink
}

type CreatePaymentMethodResponse = {
  ok: true
  result: PaymentMethod
}

async function createPaymentMethod(payload: CreatePaymentMethodPayload, options: CreatePaymentMethodOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreatePaymentMethodResponse>('/api/crm/payment-methods', payload, { asJson: true, form: options.form })
}

export { createPaymentMethod, type CreatePaymentMethodOptions, type CreatePaymentMethodPayload, type CreatePaymentMethodResponse }
