import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateAggregatorMappingPayload, updateAggregatorMapping } from '../../api'
import { aggregatorMappingKeys } from '../query/keys'

type UpdateAggregatorMappingVariables = {
  id: string
  payload: UpdateAggregatorMappingPayload
  form?: ValidationFormSink
}

function useUpdateAggregatorMappingAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateAggregatorMappingVariables) => updateAggregatorMapping(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: aggregatorMappingKeys._def })
    }
  })
}

export { useUpdateAggregatorMappingAction }
