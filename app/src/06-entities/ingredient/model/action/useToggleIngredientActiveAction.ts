import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleIngredientActive } from '../../api'
import { ingredientKeys } from '../query/keys'

function useToggleIngredientActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleIngredientActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ingredientKeys._def })
    }
  })
}

export { useToggleIngredientActiveAction }
