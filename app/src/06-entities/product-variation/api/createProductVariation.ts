import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { ProductVariation } from './types'

type CreateProductVariationPayload = {
  product_id: string
  // Kopecks (integer).
  price: number
  frontpad_id?: number | null
  external_codes?: Record<string, string> | null
  weight?: number | null
  quantity?: number | null
  is_active?: boolean
  sort_order?: number
}

type CreateProductVariationOptions = {
  form?: ValidationFormSink
}

type CreateProductVariationResponse = {
  ok: true
  result: ProductVariation
}

async function createProductVariation(
  payload: CreateProductVariationPayload,
  options: CreateProductVariationOptions = {}
) {
  const { post } = useHttpRequest()
  return post<CreateProductVariationResponse>('/api/crm/product-variations', payload, {
    asJson: true,
    form: options.form
  })
}

export {
  createProductVariation,
  type CreateProductVariationOptions,
  type CreateProductVariationPayload,
  type CreateProductVariationResponse
}
