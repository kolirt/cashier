import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateDeliveryMethodPayload, updateDeliveryMethod } from '../../api'
import { deliveryMethodKeys } from '../query/keys'

type UpdateDeliveryMethodVariables = {
  id: string
  payload: UpdateDeliveryMethodPayload
  form?: ValidationFormSink
}

function useUpdateDeliveryMethodAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateDeliveryMethodVariables) => updateDeliveryMethod(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: deliveryMethodKeys._def })
    }
  })
}

export { useUpdateDeliveryMethodAction }
