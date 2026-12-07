import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateDeliveryMethodPayload, createDeliveryMethod } from '../../api'
import { deliveryMethodKeys } from '../query/keys'

type CreateDeliveryMethodVariables = {
  payload: CreateDeliveryMethodPayload
  form?: ValidationFormSink
}

function useCreateDeliveryMethodAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateDeliveryMethodVariables) => createDeliveryMethod(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: deliveryMethodKeys._def })
    }
  })
}

export { useCreateDeliveryMethodAction }
