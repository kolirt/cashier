import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteCashRegister } from '../../api'
import { cashRegisterKeys } from '../query/keys'

function useDeleteCashRegisterAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteCashRegister(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cashRegisterKeys._def })
    }
  })
}

export { useDeleteCashRegisterAction }
