import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deletePromotion } from '../../api'
import { promotionKeys } from '../query/keys'

function useDeletePromotionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deletePromotion(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promotionKeys._def })
    }
  })
}

export { useDeletePromotionAction }
