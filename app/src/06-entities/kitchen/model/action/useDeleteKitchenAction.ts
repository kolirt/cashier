import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteKitchen } from '../../api'
import { kitchenKeys } from '../query/keys'

function useDeleteKitchenAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteKitchen(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: kitchenKeys._def })
    }
  })
}

export { useDeleteKitchenAction }
