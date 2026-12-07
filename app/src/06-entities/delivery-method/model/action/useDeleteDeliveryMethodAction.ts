import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteDeliveryMethod } from '../../api'
import { deliveryMethodKeys } from '../query/keys'

function useDeleteDeliveryMethodAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteDeliveryMethod(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: deliveryMethodKeys._def })
    }
  })
}

export { useDeleteDeliveryMethodAction }
