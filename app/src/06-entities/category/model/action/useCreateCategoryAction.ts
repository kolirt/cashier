import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateCategoryPayload, createCategory } from '../../api'
import { categoryKeys } from '../query/keys'

type CreateCategoryVariables = {
  payload: CreateCategoryPayload
  form?: ValidationFormSink
}

function useCreateCategoryAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateCategoryVariables) => createCategory(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: categoryKeys._def })
    }
  })
}

export { useCreateCategoryAction }
