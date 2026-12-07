import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleKitchenActive } from '../../api'
import { kitchenKeys } from '../query/keys'

function useToggleKitchenActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleKitchenActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: kitchenKeys._def })
    }
  })
}

export { useToggleKitchenActiveAction }
