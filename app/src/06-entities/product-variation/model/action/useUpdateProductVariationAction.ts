import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateProductVariationPayload, updateProductVariation } from '../../api'
import { productVariationKeys } from '../query/keys'

type UpdateProductVariationVariables = {
  id: string
  payload: UpdateProductVariationPayload
  form?: ValidationFormSink
}

function useUpdateProductVariationAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateProductVariationVariables) => updateProductVariation(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productVariationKeys._def })
    }
  })
}

export { useUpdateProductVariationAction }
