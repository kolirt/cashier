import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promocode, PromocodeType } from './types'

type CreatePromocodePayload = {
  region_id: string
  code: string
  type: PromocodeType
  // Provide exactly one of percent / amount (none for free_delivery).
  percent?: number | null
  amount?: number | null
  can_used_with_promotions?: boolean
  is_used_once?: boolean
  is_personal?: boolean
  first_order_only?: boolean
  min_order_amount?: number | null
  max_discount?: number | null
  limit?: number | null
  started_at?: string | null
  expired_at?: string | null
  product_ids?: string[]
  category_ids?: string[]
  is_active?: boolean
}

type CreatePromocodeOptions = {
  form?: ValidationFormSink
}

type CreatePromocodeResponse = {
  ok: true
  result: Promocode
}

async function createPromocode(payload: CreatePromocodePayload, options: CreatePromocodeOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreatePromocodeResponse>('/api/crm/promocodes', payload, { asJson: true, form: options.form })
}

export { createPromocode, type CreatePromocodeOptions, type CreatePromocodePayload, type CreatePromocodeResponse }
