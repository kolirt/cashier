import { useMutation } from '@tanstack/vue-query'

import { type CalcOperatorCartPayload, calcOperatorCart } from '../../api'

// A mutation, not a query — the preview is triggered explicitly (debounced watcher in
// the cart UI) rather than cached/refetched like a GET resource.
function useCalcCartAction() {
  return useMutation({
    mutationFn: (payload: CalcOperatorCartPayload) => calcOperatorCart(payload)
  })
}

export { useCalcCartAction }
