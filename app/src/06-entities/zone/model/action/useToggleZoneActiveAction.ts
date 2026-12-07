import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleZoneActive } from '../../api'
import { zoneKeys } from '../query/keys'

function useToggleZoneActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleZoneActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: zoneKeys._def })
    }
  })
}

export { useToggleZoneActiveAction }
