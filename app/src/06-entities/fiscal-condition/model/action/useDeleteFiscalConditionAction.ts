import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteFiscalCondition } from '../../api'
import { fiscalConditionKeys } from '../query/keys'

function useDeleteFiscalConditionAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteFiscalCondition(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: fiscalConditionKeys._def })
    }
  })
}

export { useDeleteFiscalConditionAction }
