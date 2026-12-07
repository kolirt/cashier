import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteProductVariation } from '../../api'
import { productVariationKeys } from '../query/keys'

function useDeleteProductVariationAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteProductVariation(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productVariationKeys._def })
    }
  })
}

export { useDeleteProductVariationAction }
