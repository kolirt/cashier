import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateShopPayload, createShop } from '../../api'
import { shopKeys } from '../query/keys'

type CreateShopVariables = {
  payload: CreateShopPayload
  form?: ValidationFormSink
}

function useCreateShopAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateShopVariables) => createShop(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: shopKeys._def })
    }
  })
}

export { useCreateShopAction }
