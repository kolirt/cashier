import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteStreet } from '../../api'
import { streetKeys } from '../query/keys'

function useDeleteStreetAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteStreet(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: streetKeys._def })
    }
  })
}

export { useDeleteStreetAction }
