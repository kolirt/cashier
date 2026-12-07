import { useMutation, useQueryClient } from '@tanstack/vue-query'

import { deleteCertificate } from '../../api'
import { certificateKeys } from '../query/keys'

function useDeleteCertificateAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: (id: string) => deleteCertificate(id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: certificateKeys._def })
    }
  })
}

export { useDeleteCertificateAction }
