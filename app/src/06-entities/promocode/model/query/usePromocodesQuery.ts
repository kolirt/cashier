import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetPromocodesParams, getPromocodes } from '../../api'
import { promocodeKeys } from './keys'

function usePromocodesQuery(params: MaybeRefOrGetter<GetPromocodesParams> = {}) {
  return useQuery({
    queryKey: computed(() => promocodeKeys.list(toValue(params)).queryKey),
    queryFn: () => getPromocodes(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { usePromocodesQuery }
