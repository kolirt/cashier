import type { Street } from '@/06-entities/street'

export interface StreetFormProps {
  // Existing record → edit mode (parent is immutable); absent → create mode.
  street?: Street | null
}
