import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { DeliveryMethod, DeliveryMethodType } from './types'

type UpdateDeliveryMethodPayload = {
  name: Record<string, string>
  type: DeliveryMethodType
  sort_order?: number
}

type UpdateDeliveryMethodOptions = {
  form?: ValidationFormSink
}

type UpdateDeliveryMethodResponse = {
  ok: true
  result: DeliveryMethod
}

async function updateDeliveryMethod(id: string, payload: UpdateDeliveryMethodPayload, options: UpdateDeliveryMethodOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateDeliveryMethodResponse>(`/api/crm/delivery-methods/${id}`, payload, { asJson: true, form: options.form })
}

export { updateDeliveryMethod, type UpdateDeliveryMethodOptions, type UpdateDeliveryMethodPayload, type UpdateDeliveryMethodResponse }
