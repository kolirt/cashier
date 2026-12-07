import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateProductPayload, createProduct } from '../../api'
import { productKeys } from '../query/keys'

type CreateProductVariables = {
  payload: CreateProductPayload
  form?: ValidationFormSink
}

function useCreateProductAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateProductVariables) => createProduct(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productKeys._def })
    }
  })
}

export { useCreateProductAction }
