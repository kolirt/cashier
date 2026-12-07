import { computed, reactive } from 'vue'

import { useLocalPersistence } from '@/07-shared/lib/local-persistence'

// Global admin shop context: every shop-scoped section (regions, cities, streets,
// kitchens, zones, delivery/payment methods, catalog) lists data of the active
// shop and creates new records inside it.
const SHOP_CONTEXT_ACTIVE_ID_KEY = 'shop-context.active-shop-id'

const { get, set, remove } = useLocalPersistence()

// SPA without SSR — reading storage at declaration time is safe.
const state = reactive({
  activeShopId: get<string>(SHOP_CONTEXT_ACTIVE_ID_KEY)
})

export function setActiveShop(id: string | null): void {
  state.activeShopId = id
  if (id) {
    set(SHOP_CONTEXT_ACTIVE_ID_KEY, id)
  } else {
    remove(SHOP_CONTEXT_ACTIVE_ID_KEY)
  }
}

export function useShopContextStore() {
  return {
    activeShopId: computed(() => state.activeShopId)
  }
}
