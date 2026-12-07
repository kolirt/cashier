import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteUser } from '../../api'
import { userKeys } from '../query/keys'

function useDeleteUserAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteUser(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: userKeys._def })
    }
  })
}

export { useDeleteUserAction }
