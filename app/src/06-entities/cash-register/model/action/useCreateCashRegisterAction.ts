import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateCashRegisterPayload, createCashRegister } from '../../api'
import { cashRegisterKeys } from '../query/keys'

type CreateCashRegisterVariables = {
  payload: CreateCashRegisterPayload
  form?: ValidationFormSink
}

function useCreateCashRegisterAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateCashRegisterVariables) => createCashRegister(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cashRegisterKeys._def })
    }
  })
}

export { useCreateCashRegisterAction }
