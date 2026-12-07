import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteAggregatorMapping } from '../../api'
import { aggregatorMappingKeys } from '../query/keys'

function useDeleteAggregatorMappingAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteAggregatorMapping(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: aggregatorMappingKeys._def })
    }
  })
}

export { useDeleteAggregatorMappingAction }
