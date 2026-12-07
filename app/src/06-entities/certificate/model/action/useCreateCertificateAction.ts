import { useMutation, useQueryClient } from '@tanstack/vue-query'

import type { ValidationFormSink } from '@/07-shared/lib/http-request'

import { type CreateCertificatePayload, createCertificate } from '../../api'
import { certificateKeys } from '../query/keys'

type CreateCertificateVariables = {
  payload: CreateCertificatePayload
  form?: ValidationFormSink
}

function useCreateCertificateAction() {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: ({ payload, form }: CreateCertificateVariables) => createCertificate(payload, { form }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: certificateKeys._def })
    }
  })
}

export { useCreateCertificateAction }
