import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdatePromocodePayload, updatePromocode } from '../../api'
import { promocodeKeys } from '../query/keys'

type UpdatePromocodeVariables = {
  id: string
  payload: UpdatePromocodePayload
  form?: ValidationFormSink
}

function useUpdatePromocodeAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdatePromocodeVariables) => updatePromocode(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promocodeKeys._def })
    }
  })
}

export { useUpdatePromocodeAction }
