import type { Kitchen } from '@/06-entities/kitchen'

export interface KitchenFormProps {
  // Existing record → edit mode (parent is immutable); absent → create mode.
  kitchen?: Kitchen | null
}
