import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleDeliveryMethodActive } from '../../api'
import { deliveryMethodKeys } from '../query/keys'

function useToggleDeliveryMethodActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleDeliveryMethodActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: deliveryMethodKeys._def })
    }
  })
}

export { useToggleDeliveryMethodActiveAction }
