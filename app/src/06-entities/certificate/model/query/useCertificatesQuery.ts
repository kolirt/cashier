import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetCertificatesParams, getCertificates } from '../../api'
import { certificateKeys } from './keys'

function useCertificatesQuery(params: MaybeRefOrGetter<GetCertificatesParams> = {}) {
  return useQuery({
    queryKey: computed(() => certificateKeys.list(toValue(params)).queryKey),
    queryFn: () => getCertificates(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useCertificatesQuery }
