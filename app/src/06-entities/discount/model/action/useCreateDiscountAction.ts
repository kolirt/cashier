import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateDiscountPayload, createDiscount } from '../../api'
import { discountKeys } from '../query/keys'

type CreateDiscountVariables = {
  payload: CreateDiscountPayload
  form?: ValidationFormSink
}

function useCreateDiscountAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateDiscountVariables) => createDiscount(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: discountKeys._def })
    }
  })
}

export { useCreateDiscountAction }
