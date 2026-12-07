import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateOptionPayload, createOption } from '../../api'
import { optionKeys } from '../query/keys'

type CreateOptionVariables = {
  payload: CreateOptionPayload
  form?: ValidationFormSink
}

function useCreateOptionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateOptionVariables) => createOption(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: optionKeys._def })
    }
  })
}

export { useCreateOptionAction }
