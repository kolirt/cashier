import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateFiscalConditionPayload, createFiscalCondition } from '../../api'
import { fiscalConditionKeys } from '../query/keys'

type CreateFiscalConditionVariables = {
  payload: CreateFiscalConditionPayload
  form?: ValidationFormSink
}

function useCreateFiscalConditionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateFiscalConditionVariables) => createFiscalCondition(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: fiscalConditionKeys._def })
    }
  })
}

export { useCreateFiscalConditionAction }
