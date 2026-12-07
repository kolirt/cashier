import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleCategoryActive } from '../../api'
import { categoryKeys } from '../query/keys'

function useToggleCategoryActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleCategoryActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: categoryKeys._def })
    }
  })
}

export { useToggleCategoryActiveAction }
