import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type DebitBalancePayload, debitBalance } from '../../api'
import { clientKeys } from '../query/keys'

type DebitBalanceVariables = {
  clientId: string
  balanceTypeId: string
  payload: DebitBalancePayload
  form?: ValidationFormSink
}

function useDebitBalanceAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ clientId, balanceTypeId, payload, form }: DebitBalanceVariables) =>
      debitBalance(clientId, balanceTypeId, payload, { form }),
    onSuccess: async (_response, variables) => {
      await queryClient.invalidateQueries({ queryKey: clientKeys.detail(variables.clientId).queryKey })
    }
  })
}

export { useDebitBalanceAction }
