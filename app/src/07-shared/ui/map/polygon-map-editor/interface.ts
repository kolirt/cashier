import type { HTMLAttributes } from 'vue'

// GPS point, same shape as the legacy `zones.paths` storage.
export interface LatLng {
  lat: number
  lng: number
}

export interface PolygonMapEditorProps {
  // Initial map view. Defaults to Lviv.
  center?: LatLng
  zoom?: number
  // Stroke/fill color for polygons (fill is rendered semi-transparent).
  color?: string
  // View-only mode: no toolbar, no editing — polygons are just displayed.
  readonly?: boolean
  class?: HTMLAttributes['class']
}
