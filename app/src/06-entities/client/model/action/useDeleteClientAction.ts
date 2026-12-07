import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteClient } from '../../api'
import { clientKeys } from '../query/keys'

function useDeleteClientAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteClient(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: clientKeys._def })
    }
  })
}

export { useDeleteClientAction }
