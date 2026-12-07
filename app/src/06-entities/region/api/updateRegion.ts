import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Region } from './types'

// shop_id is immutable — the backend update accepts only name + sort_order.
type UpdateRegionPayload = {
  name: Record<string, string>
  sort_order?: number
}

type UpdateRegionOptions = {
  form?: ValidationFormSink
}

type UpdateRegionResponse = {
  ok: true
  result: Region
}

async function updateRegion(id: string, payload: UpdateRegionPayload, options: UpdateRegionOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateRegionResponse>(`/api/crm/regions/${id}`, payload, { asJson: true, form: options.form })
}

export { updateRegion, type UpdateRegionOptions, type UpdateRegionPayload, type UpdateRegionResponse }
