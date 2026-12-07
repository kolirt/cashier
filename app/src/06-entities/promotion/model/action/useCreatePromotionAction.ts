import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreatePromotionPayload, createPromotion } from '../../api'
import { promotionKeys } from '../query/keys'

type CreatePromotionVariables = {
  payload: CreatePromotionPayload
  form?: ValidationFormSink
}

function useCreatePromotionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreatePromotionVariables) => createPromotion(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promotionKeys._def })
    }
  })
}

export { useCreatePromotionAction }
