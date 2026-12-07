import type { LatLng } from '@/07-shared/ui'

type Zone = {
  id: string
  kitchen_id: string
  name: string
  // Polygons: array of rings, each ring an array of GPS points (>= 3). Same shape as PolygonMapEditor.
  paths: LatLng[][]
  // Polygon color on the map, hex `#RRGGBB` (null = default indigo).
  color: string | null
  // Amounts are stored in kopecks (integers).
  delivery_price: number
  min_order_amount: number
  free_delivery_from: number | null
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type ZonesListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Zone, ZonesListMeta }
