import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateKitchenPayload, updateKitchen } from '../../api'
import { kitchenKeys } from '../query/keys'

type UpdateKitchenVariables = {
  id: string
  payload: UpdateKitchenPayload
  form?: ValidationFormSink
}

function useUpdateKitchenAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateKitchenVariables) => updateKitchen(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: kitchenKeys._def })
    }
  })
}

export { useUpdateKitchenAction }
