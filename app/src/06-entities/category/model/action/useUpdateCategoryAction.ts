import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateCategoryPayload, updateCategory } from '../../api'
import { categoryKeys } from '../query/keys'

type UpdateCategoryVariables = {
  id: string
  payload: UpdateCategoryPayload
  form?: ValidationFormSink
}

function useUpdateCategoryAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateCategoryVariables) => updateCategory(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: categoryKeys._def })
    }
  })
}

export { useUpdateCategoryAction }
