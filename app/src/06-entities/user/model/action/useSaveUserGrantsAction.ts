import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { type UserGrant, updateUserGrants } from '../../api'
import { userKeys } from '../query/keys'

type SaveUserGrantsVariables = {
  id: string
  grants: UserGrant[]
}

function useSaveUserGrantsAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, grants }: SaveUserGrantsVariables) => updateUserGrants(id, { grants }),
    onSuccess: async (_response, { id }) => {
      // Refresh this user's grants and the session user (the edit may target ourselves).
      await Promise.all([
        queryClient.invalidateQueries({ queryKey: userKeys.grants(id).queryKey }),
        queryClient.invalidateQueries({ queryKey: ['session'] })
      ])
    }
  })
}

export { useSaveUserGrantsAction }
