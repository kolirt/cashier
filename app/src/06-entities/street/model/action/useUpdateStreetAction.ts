import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateStreetPayload, updateStreet } from '../../api'
import { streetKeys } from '../query/keys'

type UpdateStreetVariables = {
  id: string
  payload: UpdateStreetPayload
  form?: ValidationFormSink
}

function useUpdateStreetAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateStreetVariables) => updateStreet(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: streetKeys._def })
    }
  })
}

export { useUpdateStreetAction }
