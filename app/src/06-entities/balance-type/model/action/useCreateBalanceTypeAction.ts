import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateBalanceTypePayload, createBalanceType } from '../../api'
import { balanceTypeKeys } from '../query/keys'

type CreateBalanceTypeVariables = {
  payload: CreateBalanceTypePayload
  form?: ValidationFormSink
}

function useCreateBalanceTypeAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateBalanceTypeVariables) => createBalanceType(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: balanceTypeKeys._def })
    }
  })
}

export { useCreateBalanceTypeAction }
