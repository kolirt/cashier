import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Product } from './types'

// Multipart (photo upload) — no `asJson`; PUT tunnels via `_method` over POST.
type UpdateProductPayload = {
  name: Record<string, string>
  description?: Record<string, string> | null
  category_id?: string | null
  tag_ids?: string[]
  ingredient_ids?: string[]
  option_ids?: string[]
  image?: File | null
  is_active?: boolean
  sort_order?: number
}

type UpdateProductOptions = {
  form?: ValidationFormSink
}

type UpdateProductResponse = {
  ok: true
  result: Product
}

async function updateProduct(id: string, payload: UpdateProductPayload, options: UpdateProductOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateProductResponse>(`/api/crm/products/${id}`, payload, { form: options.form })
}

export { updateProduct, type UpdateProductOptions, type UpdateProductPayload, type UpdateProductResponse }
