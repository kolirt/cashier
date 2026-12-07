import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteShop } from '../../api'
import { shopKeys } from '../query/keys'

function useDeleteShopAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteShop(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: shopKeys._def })
    }
  })
}

export { useDeleteShopAction }
