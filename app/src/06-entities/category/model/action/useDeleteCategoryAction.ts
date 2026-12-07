import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteCategory } from '../../api'
import { categoryKeys } from '../query/keys'

function useDeleteCategoryAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteCategory(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: categoryKeys._def })
    }
  })
}

export { useDeleteCategoryAction }
