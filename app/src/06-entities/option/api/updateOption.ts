import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { CatalogOption } from './types'

// No file uploads — sent as JSON.
type UpdateOptionPayload = {
  name: Record<string, string>
  is_active?: boolean
  sort_order?: number
}

type UpdateOptionOptions = {
  form?: ValidationFormSink
}

type UpdateOptionResponse = {
  ok: true
  result: CatalogOption
}

async function updateOption(id: string, payload: UpdateOptionPayload, options: UpdateOptionOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateOptionResponse>(`/api/crm/options/${id}`, payload, { asJson: true, form: options.form })
}

export { updateOption, type UpdateOptionOptions, type UpdateOptionPayload, type UpdateOptionResponse }
