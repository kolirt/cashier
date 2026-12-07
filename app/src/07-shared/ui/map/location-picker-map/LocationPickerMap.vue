<script lang="ts" setup>
import { refDebounced } from '@vueuse/core'
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png'
import markerIcon from 'leaflet/dist/images/marker-icon.png'
import markerShadow from 'leaflet/dist/images/marker-shadow.png'
import { LoaderCircleIcon, MapPinIcon, SearchIcon, XIcon } from 'lucide-vue-next'
import { computed, nextTick, onMounted, onUnmounted, ref, useTemplateRef, watch } from 'vue'

import { type GeocodingResult, useGeocoding } from '@/07-shared/lib/geocoding'
import { cn } from '@/07-shared/utils'

import { L } from '../polygon-map-editor/leaflet'
import type { LocationPickedEvent, LocationPickerMapProps, PickedLocation } from './interface'

// Single-point picker: search an address OR click the map to drop a draggable
// marker; the v-model carries the marker's coordinates.
const props = withDefaults(defineProps<LocationPickerMapProps>(), {
  center: () => ({ lat: 49.84, lng: 24.03 }),
  zoom: 12
})

const model = defineModel<PickedLocation | null>({ default: null })

const emit = defineEmits<{ picked: [location: LocationPickedEvent] }>()

// Vite serves Leaflet's default marker images from hashed URLs — rewire the
// icon paths, otherwise Leaflet resolves them relative to the CSS and 404s.
delete (L.Icon.Default.prototype as unknown as Record<string, unknown>)._getIconUrl
L.Icon.Default.mergeOptions({
  iconRetinaUrl: markerIcon2x,
  iconUrl: markerIcon,
  shadowUrl: markerShadow
})

const mapEl = useTemplateRef<HTMLDivElement>('mapEl')

let map: L.Map | null = null
let marker: L.Marker | null = null
// Guards the model watcher against updates we emitted ourselves.
let internalUpdate = false

const { searchAddress } = useGeocoding()

const searchInput = ref('')
const searchQuery = refDebounced(searchInput, 600)
const searchResults = ref<GeocodingResult[]>([])
const isSearching = ref(false)
const isListOpen = ref(false)
// Picking a result writes its label into the input; that debounced change must
// NOT re-open the suggestion list.
const lastPickedLabel = ref<string | null>(null)

const hasPoint = computed(() => model.value !== null)

function setModel(location: PickedLocation | null): void {
  internalUpdate = true
  model.value = location
  nextTick(() => {
    internalUpdate = false
  })
}

function placeMarker(location: PickedLocation): void {
  if (!map) return

  if (!marker) {
    marker = L.marker([location.lat, location.lng], { draggable: true }).addTo(map)
    marker.on('dragend', () => {
      if (!marker) return
      const point = marker.getLatLng()
      const picked = { lat: round(point.lat), lng: round(point.lng) }
      setModel(picked)
      emit('picked', picked)
    })
  } else {
    marker.setLatLng([location.lat, location.lng])
  }
}

function removeMarker(): void {
  marker?.remove()
  marker = null
}

function round(value: number): number {
  return Math.round(value * 1e6) / 1e6
}

function onMapClick(event: L.LeafletMouseEvent): void {
  const picked = { lat: round(event.latlng.lat), lng: round(event.latlng.lng) }
  placeMarker(picked)
  setModel(picked)
  emit('picked', picked)
}

function selectResult(result: GeocodingResult): void {
  const picked = { lat: round(result.lat), lng: round(result.lng) }
  placeMarker(picked)
  map?.setView([picked.lat, picked.lng], 16)
  setModel(picked)
  emit('picked', { ...picked, label: result.label })

  lastPickedLabel.value = result.label
  searchInput.value = result.label
  searchResults.value = []
  isListOpen.value = false
}

function clearPoint(): void {
  removeMarker()
  setModel(null)
}

watch(searchQuery, async (query) => {
  // The debounced echo of a just-picked label is not a new search.
  if (lastPickedLabel.value !== null && query === lastPickedLabel.value) return
  lastPickedLabel.value = null

  if (query.trim().length < 3) {
    searchResults.value = []
    isListOpen.value = false
    return
  }

  isSearching.value = true
  try {
    searchResults.value = await searchAddress(query)
    isListOpen.value = searchResults.value.length > 0
  } finally {
    isSearching.value = false
  }
})

onMounted(() => {
  if (!mapEl.value) return

  const initial = model.value

  map = L.map(mapEl.value, {
    center: initial ? [initial.lat, initial.lng] : [props.center.lat, props.center.lng],
    zoom: initial ? 16 : props.zoom
  })

  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map)

  map.on('click', onMapClick)

  if (initial) placeMarker(initial)
})

onUnmounted(() => {
  map?.off()
  map?.remove()
  map = null
  marker = null
})

// External model changes → move / remove the marker.
watch(
  () => model.value,
  (location) => {
    if (internalUpdate) return
    if (!location) {
      removeMarker()
      return
    }
    placeMarker(location)
    map?.setView([location.lat, location.lng], Math.max(map.getZoom(), 14))
  }
)
</script>

<template>
  <div :class="cn('flex flex-col gap-2', props.class)">
    <!-- Address search over the map -->
    <div class="relative">
      <div class="relative">
        <SearchIcon :size="16" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-slate-400" />
        <input
          v-model="searchInput"
          type="search"
          placeholder="Знайти адресу на карті…"
          aria-label="Пошук адреси"
          class="h-11 w-full rounded-lg border border-slate-300 bg-white pr-10 pl-10 text-sm text-slate-900 transition-colors placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 focus:outline-none"
          @focus="isListOpen = searchResults.length > 0"
        />
        <LoaderCircleIcon
          v-if="isSearching"
          :size="16"
          class="absolute top-1/2 right-3.5 -translate-y-1/2 animate-spin text-indigo-500"
        />
      </div>

      <ul
        v-if="isListOpen"
        class="absolute z-20 mt-1.5 flex max-h-64 w-full flex-col gap-0.5 overflow-y-auto rounded-lg border border-slate-200 bg-white p-1 shadow-lg shadow-slate-900/5"
      >
        <li v-for="result in searchResults" :key="`${result.lat}:${result.lng}`">
          <button
            type="button"
            class="flex w-full cursor-pointer items-start gap-2 rounded-md px-2.5 py-2 text-left text-sm text-slate-700 transition-colors hover:bg-indigo-50 hover:text-indigo-700"
            @click="selectResult(result)"
          >
            <MapPinIcon :size="15" class="mt-0.5 shrink-0 text-slate-400" />
            <span class="min-w-0">{{ result.label }}</span>
          </button>
        </li>
      </ul>
    </div>

    <!-- `isolate z-0` traps Leaflet's internal z-index scale inside the container. -->
    <div class="isolate z-0 h-80 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 shadow-sm">
      <div ref="mapEl" class="h-full w-full" />
    </div>

    <div class="flex min-h-6 items-center justify-between gap-3 text-xs">
      <p v-if="hasPoint" class="text-slate-500 tabular-nums">
        Мітка: {{ model!.lat.toFixed(6) }}, {{ model!.lng.toFixed(6) }} — перетягніть її, щоб скоригувати.
      </p>
      <p v-else class="text-slate-400">Знайдіть адресу або клацніть по карті, щоб поставити мітку.</p>

      <button
        v-if="hasPoint"
        type="button"
        class="flex shrink-0 cursor-pointer items-center gap-1 rounded-md px-2 py-1 font-medium text-slate-500 transition-colors hover:bg-rose-50 hover:text-rose-700"
        @click="clearPoint"
      >
        <XIcon :size="13" />
        Прибрати мітку
      </button>
    </div>
  </div>
</template>
