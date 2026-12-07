import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deletePaymentMethod } from '../../api'
import { paymentMethodKeys } from '../query/keys'

function useDeletePaymentMethodAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deletePaymentMethod(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: paymentMethodKeys._def })
    }
  })
}

export { useDeletePaymentMethodAction }
