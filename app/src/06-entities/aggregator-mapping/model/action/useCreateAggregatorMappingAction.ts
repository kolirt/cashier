import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateAggregatorMappingPayload, createAggregatorMapping } from '../../api'
import { aggregatorMappingKeys } from '../query/keys'

type CreateAggregatorMappingVariables = {
  payload: CreateAggregatorMappingPayload
  form?: ValidationFormSink
}

function useCreateAggregatorMappingAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateAggregatorMappingVariables) => createAggregatorMapping(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: aggregatorMappingKeys._def })
    }
  })
}

export { useCreateAggregatorMappingAction }
