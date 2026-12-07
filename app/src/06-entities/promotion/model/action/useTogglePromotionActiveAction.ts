import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { togglePromotionActive } from '../../api'
import { promotionKeys } from '../query/keys'

function useTogglePromotionActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => togglePromotionActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promotionKeys._def })
    }
  })
}

export { useTogglePromotionActiveAction }
