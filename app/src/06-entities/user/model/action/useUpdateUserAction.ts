import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateUserPayload, updateUser } from '../../api'
import { userKeys } from '../query/keys'

type UpdateUserVariables = {
  id: string
  payload: UpdateUserPayload
  form?: ValidationFormSink
}

function useUpdateUserAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateUserVariables) => updateUser(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: userKeys._def })
    }
  })
}

export { useUpdateUserAction }
