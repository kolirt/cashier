import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Ingredient } from './types'

// No files — plain JSON payload.
type UpdateIngredientPayload = {
  name: Record<string, string>
  frontpad_id?: number | null
  external_codes?: Record<string, string> | null
  is_active?: boolean
  sort_order?: number
}

type UpdateIngredientOptions = {
  form?: ValidationFormSink
}

type UpdateIngredientResponse = {
  ok: true
  result: Ingredient
}

async function updateIngredient(id: string, payload: UpdateIngredientPayload, options: UpdateIngredientOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateIngredientResponse>(`/api/crm/ingredients/${id}`, payload, { asJson: true, form: options.form })
}

export {
  updateIngredient,
  type UpdateIngredientOptions,
  type UpdateIngredientPayload,
  type UpdateIngredientResponse
}
