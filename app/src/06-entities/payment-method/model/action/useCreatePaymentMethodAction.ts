import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreatePaymentMethodPayload, createPaymentMethod } from '../../api'
import { paymentMethodKeys } from '../query/keys'

type CreatePaymentMethodVariables = {
  payload: CreatePaymentMethodPayload
  form?: ValidationFormSink
}

function useCreatePaymentMethodAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreatePaymentMethodVariables) => createPaymentMethod(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: paymentMethodKeys._def })
    }
  })
}

export { useCreatePaymentMethodAction }
