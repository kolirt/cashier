import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreatePagePayload, createPage } from '../../api'
import { pageKeys } from '../query/keys'

type CreatePageVariables = {
  payload: CreatePagePayload
  form?: ValidationFormSink
}

function useCreatePageAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreatePageVariables) => createPage(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: pageKeys._def })
    }
  })
}

export { useCreatePageAction }
