import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { Ingredient } from './types'

// No files — plain JSON payload.
type CreateIngredientPayload = {
  region_id: string
  name: Record<string, string>
  frontpad_id?: number | null
  external_codes?: Record<string, string> | null
  is_active?: boolean
  sort_order?: number
}

type CreateIngredientOptions = {
  form?: ValidationFormSink
}

type CreateIngredientResponse = {
  ok: true
  result: Ingredient
}

async function createIngredient(payload: CreateIngredientPayload, options: CreateIngredientOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateIngredientResponse>('/api/crm/ingredients', payload, { asJson: true, form: options.form })
}

export {
  createIngredient,
  type CreateIngredientOptions,
  type CreateIngredientPayload,
  type CreateIngredientResponse
}
