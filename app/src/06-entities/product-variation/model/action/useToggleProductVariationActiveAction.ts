import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleProductVariationActive } from '../../api'
import { productVariationKeys } from '../query/keys'

function useToggleProductVariationActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleProductVariationActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productVariationKeys._def })
    }
  })
}

export { useToggleProductVariationActiveAction }
