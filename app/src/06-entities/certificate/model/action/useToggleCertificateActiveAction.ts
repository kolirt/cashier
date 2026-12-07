import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { toggleCertificateActive } from '../../api'
import { certificateKeys } from '../query/keys'

function useToggleCertificateActiveAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => toggleCertificateActive(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: certificateKeys._def })
    }
  })
}

export { useToggleCertificateActiveAction }
