import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdatePagePayload, updatePage } from '../../api'
import { pageKeys } from '../query/keys'

type UpdatePageVariables = {
  id: string
  payload: UpdatePagePayload
  form?: ValidationFormSink
}

function useUpdatePageAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdatePageVariables) => updatePage(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: pageKeys._def })
    }
  })
}

export { useUpdatePageAction }
