import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleClientActive } from '../../api'
import { clientKeys } from '../query/keys'

function useToggleClientActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleClientActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: clientKeys._def })
    }
  })
}

export { useToggleClientActiveAction }
