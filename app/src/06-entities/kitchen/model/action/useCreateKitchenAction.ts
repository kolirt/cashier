import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateKitchenPayload, createKitchen } from '../../api'
import { kitchenKeys } from '../query/keys'

type CreateKitchenVariables = {
  payload: CreateKitchenPayload
  form?: ValidationFormSink
}

function useCreateKitchenAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateKitchenVariables) => createKitchen(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: kitchenKeys._def })
    }
  })
}

export { useCreateKitchenAction }
