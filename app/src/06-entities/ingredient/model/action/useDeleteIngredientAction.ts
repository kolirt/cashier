import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteIngredient } from '../../api'
import { ingredientKeys } from '../query/keys'

function useDeleteIngredientAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteIngredient(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ingredientKeys._def })
    }
  })
}

export { useDeleteIngredientAction }
