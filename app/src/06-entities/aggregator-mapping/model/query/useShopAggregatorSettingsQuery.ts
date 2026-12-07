import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getShopAggregatorSettings } from '../../api'
import { shopAggregatorSettingsKeys } from './keys'

function useShopAggregatorSettingsQuery(shopId: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => shopAggregatorSettingsKeys.detail(toValue(shopId)).queryKey),
    queryFn: () => getShopAggregatorSettings(toValue(shopId)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useShopAggregatorSettingsQuery }
