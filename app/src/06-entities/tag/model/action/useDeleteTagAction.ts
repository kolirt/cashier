import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteTag } from '../../api'
import { tagKeys } from '../query/keys'

function useDeleteTagAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteTag(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: tagKeys._def })
    }
  })
}

export { useDeleteTagAction }
