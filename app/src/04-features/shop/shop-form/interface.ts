import type { Shop } from '@/06-entities/shop'

export interface ShopFormProps {
  // Existing shop → edit mode; absent → create mode.
  shop?: Shop | null
}
