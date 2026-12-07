import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type UpdateCertificatePayload, updateCertificate } from '../../api'
import { certificateKeys } from '../query/keys'

type UpdateCertificateVariables = {
  id: string
  payload: UpdateCertificatePayload
  form?: ValidationFormSink
}

function useUpdateCertificateAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ id, payload, form }: UpdateCertificateVariables) => updateCertificate(id, payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: certificateKeys._def })
    }
  })
}

export { useUpdateCertificateAction }
