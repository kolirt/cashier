import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getOption } from '../../api'
import { optionKeys } from './keys'

function useOptionQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => optionKeys.detail(toValue(id)).queryKey),
    queryFn: () => getOption(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useOptionQuery }
