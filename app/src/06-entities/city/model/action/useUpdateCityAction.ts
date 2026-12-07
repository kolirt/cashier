import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateCityPayload, updateCity } from '../../api'
import { cityKeys } from '../query/keys'

type UpdateCityVariables = {
  id: string
  payload: UpdateCityPayload
  form?: ValidationFormSink
}

function useUpdateCityAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateCityVariables) => updateCity(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cityKeys._def })
    }
  })
}

export { useUpdateCityAction }
