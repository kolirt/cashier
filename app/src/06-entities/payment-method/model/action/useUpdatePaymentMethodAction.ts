import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdatePaymentMethodPayload, updatePaymentMethod } from '../../api'
import { paymentMethodKeys } from '../query/keys'

type UpdatePaymentMethodVariables = {
  id: string
  payload: UpdatePaymentMethodPayload
  form?: ValidationFormSink
}

function useUpdatePaymentMethodAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdatePaymentMethodVariables) => updatePaymentMethod(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: paymentMethodKeys._def })
    }
  })
}

export { useUpdatePaymentMethodAction }
