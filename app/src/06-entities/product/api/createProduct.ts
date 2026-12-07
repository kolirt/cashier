import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Product } from './types'

// Multipart (photo upload) — no `asJson`; http-request builds FormData.
type CreateProductPayload = {
  region_id: string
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

type CreateProductOptions = {
  form?: ValidationFormSink
}

type CreateProductResponse = {
  ok: true
  result: Product
}

async function createProduct(payload: CreateProductPayload, options: CreateProductOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateProductResponse>('/api/crm/products', payload, { form: options.form })
}

export { createProduct, type CreateProductOptions, type CreateProductPayload, type CreateProductResponse }
