import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type PlaceOperatorOrderPayload, placeOperatorOrder } from '../../api'
import { callCenterKeys } from '../query/keys'

type PlaceOrderVariables = {
  payload: PlaceOperatorOrderPayload
  form?: ValidationFormSink
}

function usePlaceOrderAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: PlaceOrderVariables) => placeOperatorOrder(payload, { form }),
    onSuccess: async () => {
      // Refreshes the client card's order history so the just-placed order shows up.
      await queryClient.invalidateQueries({ queryKey: callCenterKeys._def })
    }
  })
}

export { usePlaceOrderAction }
