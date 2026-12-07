import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdatePromotionPayload, updatePromotion } from '../../api'
import { promotionKeys } from '../query/keys'

type UpdatePromotionVariables = {
  id: string
  payload: UpdatePromotionPayload
  form?: ValidationFormSink
}

function useUpdatePromotionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdatePromotionVariables) => updatePromotion(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promotionKeys._def })
    }
  })
}

export { useUpdatePromotionAction }
