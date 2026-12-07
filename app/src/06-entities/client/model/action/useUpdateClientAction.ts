import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateClientPayload, updateClient } from '../../api'
import { clientKeys } from '../query/keys'

type UpdateClientVariables = {
  id: string
  payload: UpdateClientPayload
  form?: ValidationFormSink
}

function useUpdateClientAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateClientVariables) => updateClient(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: clientKeys._def })
    }
  })
}

export { useUpdateClientAction }
