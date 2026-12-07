import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateOptionPayload, updateOption } from '../../api'
import { optionKeys } from '../query/keys'

type UpdateOptionVariables = {
  id: string
  payload: UpdateOptionPayload
  form?: ValidationFormSink
}

function useUpdateOptionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateOptionVariables) => updateOption(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: optionKeys._def })
    }
  })
}

export { useUpdateOptionAction }
