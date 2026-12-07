import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleRegionActive } from '../../api'
import { regionKeys } from '../query/keys'

function useToggleRegionActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleRegionActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: regionKeys._def })
    }
  })
}

export { useToggleRegionActiveAction }
