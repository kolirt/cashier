type Kitchen = {
  id: string
  region_id: string
  name: string
  frontpad_affiliate: number | null
  frontpad_point: number | null
  // External Glovo store id (glovo-type shops).
  glovo_store_id: string | null
  address: string | null
  // Backend returns coordinates as a nested object (or null); write via top-level lat/lon.
  coordinates: { lat: number; lon: number } | null
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type KitchensListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Kitchen, KitchensListMeta }
