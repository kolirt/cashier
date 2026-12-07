import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateUserPayload, createUser } from '../../api'
import { userKeys } from '../query/keys'

type CreateUserVariables = {
  payload: CreateUserPayload
  form?: ValidationFormSink
}

function useCreateUserAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateUserVariables) => createUser(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: userKeys._def })
    }
  })
}

export { useCreateUserAction }
