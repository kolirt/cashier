import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteRegion } from '../../api'
import { regionKeys } from '../query/keys'

function useDeleteRegionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteRegion(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: regionKeys._def })
    }
  })
}

export { useDeleteRegionAction }
