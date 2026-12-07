import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateProductVariationPayload, createProductVariation } from '../../api'
import { productVariationKeys } from '../query/keys'

type CreateProductVariationVariables = {
  payload: CreateProductVariationPayload
  form?: ValidationFormSink
}

function useCreateProductVariationAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateProductVariationVariables) => createProductVariation(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productVariationKeys._def })
    }
  })
}

export { useCreateProductVariationAction }
