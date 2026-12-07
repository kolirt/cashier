import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateZonePayload, createZone } from '../../api'
import { zoneKeys } from '../query/keys'

type CreateZoneVariables = {
  payload: CreateZonePayload
  form?: ValidationFormSink
}

function useCreateZoneAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateZoneVariables) => createZone(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: zoneKeys._def })
    }
  })
}

export { useCreateZoneAction }
