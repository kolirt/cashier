import { useHttpRequest } from '@/07-shared/lib/http-request'

type DeleteIngredientResponse = {
  ok: true
}

async function deleteIngredient(id: string) {
  const { delete: del } = useHttpRequest()
  return del<DeleteIngredientResponse>(`/api/crm/ingredients/${id}`, {}, { asJson: true })
}

export { deleteIngredient, type DeleteIngredientResponse }
