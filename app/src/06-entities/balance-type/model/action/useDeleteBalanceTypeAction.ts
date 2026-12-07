import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteBalanceType } from '../../api'
import { balanceTypeKeys } from '../query/keys'

function useDeleteBalanceTypeAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteBalanceType(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: balanceTypeKeys._def })
    }
  })
}

export { useDeleteBalanceTypeAction }
