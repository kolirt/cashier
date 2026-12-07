import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreatePromocodePayload, createPromocode } from '../../api'
import { promocodeKeys } from '../query/keys'

type CreatePromocodeVariables = {
  payload: CreatePromocodePayload
  form?: ValidationFormSink
}

function useCreatePromocodeAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreatePromocodeVariables) => createPromocode(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promocodeKeys._def })
    }
  })
}

export { useCreatePromocodeAction }
