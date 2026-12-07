import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleUserActive } from '../../api'
import { userKeys } from '../query/keys'

function useToggleUserActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleUserActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: userKeys._def })
    }
  })
}

export { useToggleUserActiveAction }
