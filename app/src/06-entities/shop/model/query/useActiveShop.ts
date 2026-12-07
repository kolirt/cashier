import { computed } from 'vue'

import { useShopContextStore } from '../store'
import { useShopsQuery } from './useShopsQuery'

// The active shop of the global admin context, resolved against the shops list.
// Create-forms take languages / default_language from it; list pages filter by its id.
function useActiveShop() {
  const { activeShopId } = useShopContextStore()
  const shopsQuery = useShopsQuery({ page: 1, perPage: 100 })

  const shops = computed(() => shopsQuery.data.value?.items ?? [])
  const activeShop = computed(() => shops.value.find((shop) => shop.id === activeShopId.value) ?? null)

  return {
    activeShopId,
    activeShop,
    shops,
    isPending: shopsQuery.isPending
  }
}

export { useActiveShop }
