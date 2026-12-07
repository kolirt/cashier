import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateTagPayload, createTag } from '../../api'
import { tagKeys } from '../query/keys'

type CreateTagVariables = {
  payload: CreateTagPayload
  form?: ValidationFormSink
}

function useCreateTagAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateTagVariables) => createTag(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: tagKeys._def })
    }
  })
}

export { useCreateTagAction }
