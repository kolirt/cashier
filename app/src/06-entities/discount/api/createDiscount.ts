import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Discount } from './types'

type CreateDiscountPayload = {
  region_id: string
  product_variation_id: string
  // Kopecks (integer).
  price: number
  start_at?: string | null
  end_at?: string | null
  quantity?: number | null
  is_active?: boolean
}

type CreateDiscountOptions = {
  form?: ValidationFormSink
}

type CreateDiscountResponse = {
  ok: true
  result: Discount
}

async function createDiscount(payload: CreateDiscountPayload, options: CreateDiscountOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateDiscountResponse>('/api/crm/discounts', payload, { asJson: true, form: options.form })
}

export { createDiscount, type CreateDiscountOptions, type CreateDiscountPayload, type CreateDiscountResponse }
