import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Category } from './types'

// Multipart (photo upload) — no `asJson`; PUT tunnels via `_method` over POST.
type UpdateCategoryPayload = {
  name: Record<string, string>
  image?: File | null
  is_active?: boolean
  sort_order?: number
}

type UpdateCategoryOptions = {
  form?: ValidationFormSink
}

type UpdateCategoryResponse = {
  ok: true
  result: Category
}

async function updateCategory(id: string, payload: UpdateCategoryPayload, options: UpdateCategoryOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateCategoryResponse>(`/api/crm/categories/${id}`, payload, { form: options.form })
}

export { updateCategory, type UpdateCategoryOptions, type UpdateCategoryPayload, type UpdateCategoryResponse }
