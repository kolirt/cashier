import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { togglePromocodeActive } from '../../api'
import { promocodeKeys } from '../query/keys'

function useTogglePromocodeActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => togglePromocodeActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promocodeKeys._def })
    }
  })
}

export { useTogglePromocodeActiveAction }
