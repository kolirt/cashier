import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleStreetActive } from '../../api'
import { streetKeys } from '../query/keys'

function useToggleStreetActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleStreetActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: streetKeys._def })
    }
  })
}

export { useToggleStreetActiveAction }
