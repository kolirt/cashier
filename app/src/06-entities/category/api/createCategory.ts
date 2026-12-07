import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Category } from './types'

// Multipart (photo upload) — no `asJson`; http-request builds FormData.
type CreateCategoryPayload = {
  region_id: string
  name: Record<string, string>
  image?: File | null
  is_active?: boolean
  sort_order?: number
}

type CreateCategoryOptions = {
  form?: ValidationFormSink
}

type CreateCategoryResponse = {
  ok: true
  result: Category
}

async function createCategory(payload: CreateCategoryPayload, options: CreateCategoryOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateCategoryResponse>('/api/crm/categories', payload, { form: options.form })
}

export { createCategory, type CreateCategoryOptions, type CreateCategoryPayload, type CreateCategoryResponse }
