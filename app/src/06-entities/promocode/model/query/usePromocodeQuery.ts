import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getPromocode } from '../../api'
import { promocodeKeys } from './keys'

function usePromocodeQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => promocodeKeys.detail(toValue(id)).queryKey),
    queryFn: () => getPromocode(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { usePromocodeQuery }
