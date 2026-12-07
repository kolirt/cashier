import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promotion, PromotionSchedule } from './types'

// region_id is create-only and never sent on update.
type UpdatePromotionPayload = {
  name: Record<string, string>
  nth: number
  percent: number
  category_ids?: string[]
  schedule?: PromotionSchedule | null
  group_key?: string | null
  is_active?: boolean
}

type UpdatePromotionOptions = {
  form?: ValidationFormSink
}

type UpdatePromotionResponse = {
  ok: true
  result: Promotion
}

async function updatePromotion(id: string, payload: UpdatePromotionPayload, options: UpdatePromotionOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdatePromotionResponse>(`/api/crm/promotions/${id}`, payload, { asJson: true, form: options.form })
}

export { updatePromotion, type UpdatePromotionOptions, type UpdatePromotionPayload, type UpdatePromotionResponse }
