import type { City } from '@/06-entities/city'

export interface CityFormProps {
  // Existing record → edit mode (parent is immutable); absent → create mode.
  city?: City | null
}
