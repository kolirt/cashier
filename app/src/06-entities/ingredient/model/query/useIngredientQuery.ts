import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getIngredient } from '../../api'
import { ingredientKeys } from './keys'

function useIngredientQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => ingredientKeys.detail(toValue(id)).queryKey),
    queryFn: () => getIngredient(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useIngredientQuery }
