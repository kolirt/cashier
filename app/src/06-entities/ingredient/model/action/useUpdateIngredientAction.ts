import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateIngredientPayload, updateIngredient } from '../../api'
import { ingredientKeys } from '../query/keys'

type UpdateIngredientVariables = {
  id: string
  payload: UpdateIngredientPayload
  form?: ValidationFormSink
}

function useUpdateIngredientAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateIngredientVariables) => updateIngredient(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ingredientKeys._def })
    }
  })
}

export { useUpdateIngredientAction }
