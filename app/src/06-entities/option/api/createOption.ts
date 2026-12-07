import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { CatalogOption } from './types'

// No file uploads — sent as JSON.
type CreateOptionPayload = {
  region_id: string
  name: Record<string, string>
  is_active?: boolean
  sort_order?: number
}

type CreateOptionOptions = {
  form?: ValidationFormSink
}

type CreateOptionResponse = {
  ok: true
  result: CatalogOption
}

async function createOption(payload: CreateOptionPayload, options: CreateOptionOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateOptionResponse>('/api/crm/options', payload, { asJson: true, form: options.form })
}

export { createOption, type CreateOptionOptions, type CreateOptionPayload, type CreateOptionResponse }
