import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { togglePaymentMethodActive } from '../../api'
import { paymentMethodKeys } from '../query/keys'

function useTogglePaymentMethodActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => togglePaymentMethodActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: paymentMethodKeys._def })
    }
  })
}

export { useTogglePaymentMethodActiveAction }
