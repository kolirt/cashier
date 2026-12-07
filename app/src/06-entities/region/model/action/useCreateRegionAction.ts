import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateRegionPayload, createRegion } from '../../api'
import { regionKeys } from '../query/keys'

type CreateRegionVariables = {
  payload: CreateRegionPayload
  form?: ValidationFormSink
}

function useCreateRegionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateRegionVariables) => createRegion(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: regionKeys._def })
    }
  })
}

export { useCreateRegionAction }
