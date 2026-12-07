import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { ProductVariation } from './types'

type UpdateProductVariationPayload = {
  // Kopecks (integer).
  price: number
  frontpad_id?: number | null
  external_codes?: Record<string, string> | null
  weight?: number | null
  quantity?: number | null
  is_active?: boolean
  sort_order?: number
}

type UpdateProductVariationOptions = {
  form?: ValidationFormSink
}

type UpdateProductVariationResponse = {
  ok: true
  result: ProductVariation
}

async function updateProductVariation(
  id: string,
  payload: UpdateProductVariationPayload,
  options: UpdateProductVariationOptions = {}
) {
  const { put } = useHttpRequest()
  return put<UpdateProductVariationResponse>(`/api/crm/product-variations/${id}`, payload, {
    asJson: true,
    form: options.form
  })
}

export {
  updateProductVariation,
  type UpdateProductVariationOptions,
  type UpdateProductVariationPayload,
  type UpdateProductVariationResponse
}
