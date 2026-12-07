import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateProductPayload, updateProduct } from '../../api'
import { productKeys } from '../query/keys'

type UpdateProductVariables = {
  id: string
  payload: UpdateProductPayload
  form?: ValidationFormSink
}

function useUpdateProductAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateProductVariables) => updateProduct(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productKeys._def })
    }
  })
}

export { useUpdateProductAction }
