import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleCashRegisterActive } from '../../api'
import { cashRegisterKeys } from '../query/keys'

function useToggleCashRegisterActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleCashRegisterActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cashRegisterKeys._def })
    }
  })
}

export { useToggleCashRegisterActiveAction }
