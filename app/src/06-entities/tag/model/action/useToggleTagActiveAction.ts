import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleTagActive } from '../../api'
import { tagKeys } from '../query/keys'

function useToggleTagActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleTagActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: tagKeys._def })
    }
  })
}

export { useToggleTagActiveAction }
