import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteZone } from '../../api'
import { zoneKeys } from '../query/keys'

function useDeleteZoneAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteZone(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: zoneKeys._def })
    }
  })
}

export { useDeleteZoneAction }
