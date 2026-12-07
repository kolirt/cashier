import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateCashRegisterPayload, updateCashRegister } from '../../api'
import { cashRegisterKeys } from '../query/keys'

type UpdateCashRegisterVariables = {
  id: string
  payload: UpdateCashRegisterPayload
  form?: ValidationFormSink
}

function useUpdateCashRegisterAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateCashRegisterVariables) => updateCashRegister(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cashRegisterKeys._def })
    }
  })
}

export { useUpdateCashRegisterAction }
