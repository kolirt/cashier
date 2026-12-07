import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleOptionActive } from '../../api'
import { optionKeys } from '../query/keys'

function useToggleOptionActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleOptionActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: optionKeys._def })
    }
  })
}

export { useToggleOptionActiveAction }
