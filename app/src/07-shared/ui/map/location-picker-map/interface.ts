import type { HTMLAttributes } from 'vue'

interface PickedLocation {
  lat: number
  lng: number
}

interface LocationPickedEvent extends PickedLocation {
  // Present when the point came from an address-search result.
  label?: string
}

interface LocationPickerMapProps {
  center?: PickedLocation
  zoom?: number
  class?: HTMLAttributes['class']
}

export type { LocationPickedEvent, LocationPickerMapProps, PickedLocation }
