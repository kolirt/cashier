import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Tag } from './types'

// No file uploads — sent as JSON.
type CreateTagPayload = {
  region_id: string
  name: Record<string, string>
  is_active?: boolean
  sort_order?: number
}

type CreateTagOptions = {
  form?: ValidationFormSink
}

type CreateTagResponse = {
  ok: true
  result: Tag
}

async function createTag(payload: CreateTagPayload, options: CreateTagOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateTagResponse>('/api/crm/tags', payload, { asJson: true, form: options.form })
}

export { createTag, type CreateTagOptions, type CreateTagPayload, type CreateTagResponse }
