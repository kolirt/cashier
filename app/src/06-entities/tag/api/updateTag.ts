import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Tag } from './types'

// No file uploads — sent as JSON.
type UpdateTagPayload = {
  name: Record<string, string>
  is_active?: boolean
  sort_order?: number
}

type UpdateTagOptions = {
  form?: ValidationFormSink
}

type UpdateTagResponse = {
  ok: true
  result: Tag
}

async function updateTag(id: string, payload: UpdateTagPayload, options: UpdateTagOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateTagResponse>(`/api/crm/tags/${id}`, payload, { asJson: true, form: options.form })
}

export { updateTag, type UpdateTagOptions, type UpdateTagPayload, type UpdateTagResponse }
