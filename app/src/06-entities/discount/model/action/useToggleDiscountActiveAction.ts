import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleDiscountActive } from '../../api'
import { discountKeys } from '../query/keys'

function useToggleDiscountActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleDiscountActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: discountKeys._def })
    }
  })
}

export { useToggleDiscountActiveAction }
