import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateTagPayload, updateTag } from '../../api'
import { tagKeys } from '../query/keys'

type UpdateTagVariables = {
  id: string
  payload: UpdateTagPayload
  form?: ValidationFormSink
}

function useUpdateTagAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateTagVariables) => updateTag(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: tagKeys._def })
    }
  })
}

export { useUpdateTagAction }
