import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteCity } from '../../api'
import { cityKeys } from '../query/keys'

function useDeleteCityAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteCity(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cityKeys._def })
    }
  })
}

export { useDeleteCityAction }
