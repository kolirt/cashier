import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { createReturnReceipt } from '../../api'
import { orderKeys } from '../query/keys'

function useCreateReturnReceiptAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (orderId: string) => createReturnReceipt(orderId),
    onSuccess: async (_response, orderId) => {
      await queryClient.invalidateQueries({ queryKey: orderKeys.receipts(orderId).queryKey })
      await queryClient.invalidateQueries({ queryKey: orderKeys.detail(orderId).queryKey })
    }
  })
}

export { useCreateReturnReceiptAction }
