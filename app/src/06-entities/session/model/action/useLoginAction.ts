import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { type LoginOptions, type LoginPayload, login as loginApi } from '../../api'
import { sessionKeys } from '../query/keys'
import { markAuthenticated } from '../store'

type LoginVariables = { payload: LoginPayload } & LoginOptions

function useLoginAction() {
  const queryClient = useQueryClient()

  return useMutation({
    // `form` (validation-kit sink) rides along so server 422 errors land on the fields.
    mutationFn: ({ payload, form }: LoginVariables) => loginApi(payload, { form }),
    onSuccess: async () => {
      markAuthenticated()
      await queryClient.invalidateQueries({ queryKey: sessionKeys.me.queryKey })
    }
  })
}

export { useLoginAction }
