import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleCityActive } from '../../api'
import { cityKeys } from '../query/keys'

function useToggleCityActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleCityActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: cityKeys._def })
    }
  })
}

export { useToggleCityActiveAction }
