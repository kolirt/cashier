import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteDiscount } from '../../api'
import { discountKeys } from '../query/keys'

function useDeleteDiscountAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteDiscount(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: discountKeys._def })
    }
  })
}

export { useDeleteDiscountAction }
