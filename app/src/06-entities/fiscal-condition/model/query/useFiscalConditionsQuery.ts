import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetFiscalConditionsParams, getFiscalConditions } from '../../api'
import { fiscalConditionKeys } from './keys'

function useFiscalConditionsQuery(params: MaybeRefOrGetter<GetFiscalConditionsParams> = {}) {
  return useQuery({
    queryKey: computed(() => fiscalConditionKeys.list(toValue(params)).queryKey),
    queryFn: () => getFiscalConditions(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useFiscalConditionsQuery }
