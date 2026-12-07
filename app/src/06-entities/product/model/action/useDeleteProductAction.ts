import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteProduct } from '../../api'
import { productKeys } from '../query/keys'

function useDeleteProductAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteProduct(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productKeys._def })
    }
  })
}

export { useDeleteProductAction }
