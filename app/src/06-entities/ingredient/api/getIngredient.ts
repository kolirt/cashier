import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Ingredient } from './types'

type GetIngredientResponse = {
  ok: true
  result: Ingredient
}

async function getIngredient(id: string) {
  const { get } = useHttpRequest()
  return get<GetIngredientResponse>(`/api/crm/ingredients/${id}`)
}

export { getIngredient, type GetIngredientResponse }
