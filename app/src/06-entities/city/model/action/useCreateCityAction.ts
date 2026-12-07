import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateCityPayload, createCity } from '../../api'
import { cityKeys } from '../query/keys'

type CreateCityVariables = {
  payload: CreateCityPayload
  form?: ValidationFormSink
}

function useCreateCityAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateCityVariables) => createCity(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cityKeys._def })
    }
  })
}

export { useCreateCityAction }
