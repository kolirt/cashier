import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreditBalancePayload, creditBalance } from '../../api'
import { clientKeys } from '../query/keys'

type CreditBalanceVariables = {
  clientId: string
  balanceTypeId: string
  payload: CreditBalancePayload
  form?: ValidationFormSink
}

function useCreditBalanceAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ clientId, balanceTypeId, payload, form }: CreditBalanceVariables) =>
      creditBalance(clientId, balanceTypeId, payload, { form }),
    onSuccess: async (_response, variables) => {
      await queryClient.invalidateQueries({ queryKey: clientKeys.detail(variables.clientId).queryKey })
    }
  })
}

export { useCreditBalanceAction }
