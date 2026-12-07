import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deletePage } from '../../api'
import { pageKeys } from '../query/keys'

function useDeletePageAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deletePage(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: pageKeys._def })
    }
  })
}

export { useDeletePageAction }
