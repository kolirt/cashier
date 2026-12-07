import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateShopPayload, updateShop } from '../../api'
import { shopKeys } from '../query/keys'

type UpdateShopVariables = {
  id: string
  payload: UpdateShopPayload
  form?: ValidationFormSink
}

function useUpdateShopAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateShopVariables) => updateShop(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: shopKeys._def })
    }
  })
}

export { useUpdateShopAction }
