import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateDiscountPayload, updateDiscount } from '../../api'
import { discountKeys } from '../query/keys'

type UpdateDiscountVariables = {
  id: string
  payload: UpdateDiscountPayload
  form?: ValidationFormSink
}

function useUpdateDiscountAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateDiscountVariables) => updateDiscount(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: discountKeys._def })
    }
  })
}

export { useUpdateDiscountAction }
