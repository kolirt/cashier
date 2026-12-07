// Address search over OSM Nominatim (an EXTERNAL service): the shared
// http-request wrapper targets our own API (base URL / CSRF / credentials),
// so this module owns its transport. Nominatim usage policy: max 1 rps —
// callers must debounce their input.
type GeocodingResult = {
  label: string
  lat: number
  lng: number
}

type NominatimItem = {
  display_name: string
  lat: string
  lon: string
}

const NOMINATIM_SEARCH_URL = 'https://nominatim.openstreetmap.org/search'

export function useGeocoding() {
  async function searchAddress(query: string, limit = 5): Promise<GeocodingResult[]> {
    const trimmed = query.trim()
    if (trimmed.length < 3) return []

    const params = new URLSearchParams({
      format: 'jsonv2',
      q: trimmed,
      limit: String(limit),
      'accept-language': 'uk'
    })

    const response = await fetch(`${NOMINATIM_SEARCH_URL}?${params.toString()}`, {
      headers: { Accept: 'application/json' }
    })
    if (!response.ok) return []

    const items = (await response.json()) as NominatimItem[]

    return items
      .map((item) => ({ label: item.display_name, lat: Number(item.lat), lng: Number(item.lon) }))
      .filter((item) => Number.isFinite(item.lat) && Number.isFinite(item.lng))
  }

  return { searchAddress }
}

export type { GeocodingResult }
