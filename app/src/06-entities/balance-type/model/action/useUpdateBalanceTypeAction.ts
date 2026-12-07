import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateBalanceTypePayload, updateBalanceType } from '../../api'
import { balanceTypeKeys } from '../query/keys'

type UpdateBalanceTypeVariables = {
  id: string
  payload: UpdateBalanceTypePayload
  form?: ValidationFormSink
}

function useUpdateBalanceTypeAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateBalanceTypeVariables) => updateBalanceType(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: balanceTypeKeys._def })
    }
  })
}

export { useUpdateBalanceTypeAction }
