import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Ingredient } from './types'

type ToggleIngredientActiveResponse = {
  ok: true
  result: Ingredient
}

async function toggleIngredientActive(id: string) {
  const { post } = useHttpRequest()
  return post<ToggleIngredientActiveResponse>(`/api/crm/ingredients/${id}/toggle-active`, {}, { asJson: true })
}

export { toggleIngredientActive, type ToggleIngredientActiveResponse }
