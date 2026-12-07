import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateIngredientPayload, createIngredient } from '../../api'
import { ingredientKeys } from '../query/keys'

type CreateIngredientVariables = {
  payload: CreateIngredientPayload
  form?: ValidationFormSink
}

function useCreateIngredientAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateIngredientVariables) => createIngredient(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ingredientKeys._def })
    }
  })
}

export { useCreateIngredientAction }
