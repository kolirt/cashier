import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleBalanceTypeActive } from '../../api'
import { balanceTypeKeys } from '../query/keys'

function useToggleBalanceTypeActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleBalanceTypeActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: balanceTypeKeys._def })
    }
  })
}

export { useToggleBalanceTypeActiveAction }
