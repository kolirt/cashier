import type { Region } from '@/06-entities/region'

export interface RegionFormProps {
  // Existing region → edit mode (shop is immutable); absent → create mode.
  region?: Region | null
}
