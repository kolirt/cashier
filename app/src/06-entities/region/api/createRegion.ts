import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Region } from './types'

type CreateRegionPayload = {
  shop_id: string
  name: Record<string, string>
  is_active?: boolean
  sort_order?: number
}

type CreateRegionOptions = {
  form?: ValidationFormSink
}

type CreateRegionResponse = {
  ok: true
  result: Region
}

async function createRegion(payload: CreateRegionPayload, options: CreateRegionOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateRegionResponse>('/api/crm/regions', payload, { asJson: true, form: options.form })
}

export { createRegion, type CreateRegionOptions, type CreateRegionPayload, type CreateRegionResponse }
