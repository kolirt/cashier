import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteOption } from '../../api'
import { optionKeys } from '../query/keys'

function useDeleteOptionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteOption(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: optionKeys._def })
    }
  })
}

export { useDeleteOptionAction }
