import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { logout as logoutApi } from '../../api'
import { isAuthQuery } from '../query/isAuthQuery'
import { clearAuthenticated } from '../store'

function useLogoutAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: () => logoutApi(),
    // onSettled runs even if the API call fails, so state is always cleared.
    onSettled: () => {
      clearAuthenticated()
      queryClient.removeQueries({ predicate: isAuthQuery })
    }
  })
}

export { useLogoutAction }
