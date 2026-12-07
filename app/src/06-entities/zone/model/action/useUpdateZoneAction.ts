import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateZonePayload, updateZone } from '../../api'
import { zoneKeys } from '../query/keys'

type UpdateZoneVariables = {
  id: string
  payload: UpdateZonePayload
  form?: ValidationFormSink
}

function useUpdateZoneAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateZoneVariables) => updateZone(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: zoneKeys._def })
    }
  })
}

export { useUpdateZoneAction }
