import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promocode, PromocodeType } from './types'

// region_id is create-only and never sent on update.
type UpdatePromocodePayload = {
  code: string
  type: PromocodeType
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

type UpdatePromocodeOptions = {
  form?: ValidationFormSink
}

type UpdatePromocodeResponse = {
  ok: true
  result: Promocode
}

async function updatePromocode(id: string, payload: UpdatePromocodePayload, options: UpdatePromocodeOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdatePromocodeResponse>(`/api/crm/promocodes/${id}`, payload, { asJson: true, form: options.form })
}

export { updatePromocode, type UpdatePromocodeOptions, type UpdatePromocodePayload, type UpdatePromocodeResponse }
