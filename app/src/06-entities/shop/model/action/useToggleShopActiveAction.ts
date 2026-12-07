import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleShopActive } from '../../api'
import { shopKeys } from '../query/keys'

function useToggleShopActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleShopActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: shopKeys._def })
    }
  })
}

export { useToggleShopActiveAction }
