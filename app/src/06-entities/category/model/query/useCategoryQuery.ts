import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getCategory } from '../../api'
import { categoryKeys } from './keys'

function useCategoryQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => categoryKeys.detail(toValue(id)).queryKey),
    queryFn: () => getCategory(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useCategoryQuery }
