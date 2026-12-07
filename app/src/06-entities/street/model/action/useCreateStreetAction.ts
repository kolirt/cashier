import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateStreetPayload, createStreet } from '../../api'
import { streetKeys } from '../query/keys'

type CreateStreetVariables = {
  payload: CreateStreetPayload
  form?: ValidationFormSink
}

function useCreateStreetAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateStreetVariables) => createStreet(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: streetKeys._def })
    }
  })
}

export { useCreateStreetAction }
