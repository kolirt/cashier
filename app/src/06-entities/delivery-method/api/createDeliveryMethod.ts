import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { DeliveryMethod, DeliveryMethodType } from './types'

type CreateDeliveryMethodPayload = {
  region_id: string
  name: Record<string, string>
  type: DeliveryMethodType
  is_active?: boolean
  sort_order?: number
}

type CreateDeliveryMethodOptions = {
  form?: ValidationFormSink
}

type CreateDeliveryMethodResponse = {
  ok: true
  result: DeliveryMethod
}

async function createDeliveryMethod(payload: CreateDeliveryMethodPayload, options: CreateDeliveryMethodOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateDeliveryMethodResponse>('/api/crm/delivery-methods', payload, { asJson: true, form: options.form })
}

export { createDeliveryMethod, type CreateDeliveryMethodOptions, type CreateDeliveryMethodPayload, type CreateDeliveryMethodResponse }
