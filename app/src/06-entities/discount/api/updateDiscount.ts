import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Discount } from './types'

// region_id and product_variation_id are create-only and never sent on update.
type UpdateDiscountPayload = {
  // Kopecks (integer).
  price: number
  start_at?: string | null
  end_at?: string | null
  quantity?: number | null
  is_active?: boolean
}

type UpdateDiscountOptions = {
  form?: ValidationFormSink
}

type UpdateDiscountResponse = {
  ok: true
  result: Discount
}

async function updateDiscount(id: string, payload: UpdateDiscountPayload, options: UpdateDiscountOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateDiscountResponse>(`/api/crm/discounts/${id}`, payload, { asJson: true, form: options.form })
}

export { updateDiscount, type UpdateDiscountOptions, type UpdateDiscountPayload, type UpdateDiscountResponse }
