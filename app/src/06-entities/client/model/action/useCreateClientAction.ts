import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateClientPayload, createClient } from '../../api'
import { clientKeys } from '../query/keys'

type CreateClientVariables = {
  payload: CreateClientPayload
  form?: ValidationFormSink
}

function useCreateClientAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateClientVariables) => createClient(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: clientKeys._def })
    }
  })
}

export { useCreateClientAction }
