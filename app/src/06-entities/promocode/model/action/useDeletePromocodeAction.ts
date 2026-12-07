import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deletePromocode } from '../../api'
import { promocodeKeys } from '../query/keys'

function useDeletePromocodeAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deletePromocode(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: promocodeKeys._def })
    }
  })
}

export { useDeletePromocodeAction }
