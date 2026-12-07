import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateRegionPayload, updateRegion } from '../../api'
import { regionKeys } from '../query/keys'

type UpdateRegionVariables = {
  id: string
  payload: UpdateRegionPayload
  form?: ValidationFormSink
}

function useUpdateRegionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateRegionVariables) => updateRegion(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: regionKeys._def })
    }
  })
}

export { useUpdateRegionAction }
