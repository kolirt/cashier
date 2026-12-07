import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleProductActive } from '../../api'
import { productKeys } from '../query/keys'

function useToggleProductActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleProductActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: productKeys._def })
    }
  })
}

export { useToggleProductActiveAction }
