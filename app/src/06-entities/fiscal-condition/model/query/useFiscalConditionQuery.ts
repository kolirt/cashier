import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getFiscalCondition } from '../../api'
import { fiscalConditionKeys } from './keys'

function useFiscalConditionQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => fiscalConditionKeys.detail(toValue(id)).queryKey),
    queryFn: () => getFiscalCondition(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useFiscalConditionQuery }
