import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetClientsParams, getClients } from '../../api'
import { clientKeys } from './keys'

function useClientsQuery(params: MaybeRefOrGetter<GetClientsParams> = {}) {
  return useQuery({
    queryKey: computed(() => clientKeys.list(toValue(params)).queryKey),
    queryFn: () => getClients(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useClientsQuery }
