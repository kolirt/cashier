import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getCertificate } from '../../api'
import { certificateKeys } from './keys'

function useCertificateQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => certificateKeys.detail(toValue(id)).queryKey),
    queryFn: () => getCertificate(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useCertificateQuery }
