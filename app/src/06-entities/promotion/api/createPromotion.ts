import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promotion, PromotionSchedule } from './types'

type CreatePromotionPayload = {
  region_id: string
  name: Record<string, string>
  nth: number
  percent: number
  category_ids?: string[]
  schedule?: PromotionSchedule | null
  group_key?: string | null
  is_active?: boolean
}

type CreatePromotionOptions = {
  form?: ValidationFormSink
}

type CreatePromotionResponse = {
  ok: true
  result: Promotion
}

async function createPromotion(payload: CreatePromotionPayload, options: CreatePromotionOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreatePromotionResponse>('/api/crm/promotions', payload, { asJson: true, form: options.form })
}

export { createPromotion, type CreatePromotionOptions, type CreatePromotionPayload, type CreatePromotionResponse }
