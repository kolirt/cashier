import type { Zone } from '@/06-entities/zone'

export interface ZoneFormProps {
  // Existing record → edit mode (parent is immutable); absent → create mode.
  zone?: Zone | null
}
