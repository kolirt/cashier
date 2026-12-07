import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateFiscalConditionPayload, updateFiscalCondition } from '../../api'
import { fiscalConditionKeys } from '../query/keys'

type UpdateFiscalConditionVariables = {
  id: string
  payload: UpdateFiscalConditionPayload
  form?: ValidationFormSink
}

function useUpdateFiscalConditionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateFiscalConditionVariables) => updateFiscalCondition(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: fiscalConditionKeys._def })
    }
  })
}

export { useUpdateFiscalConditionAction }
