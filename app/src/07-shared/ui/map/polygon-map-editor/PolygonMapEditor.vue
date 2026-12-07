<script lang="ts" setup>
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png'
import markerIcon from 'leaflet/dist/images/marker-icon.png'
import markerShadow from 'leaflet/dist/images/marker-shadow.png'
import { nextTick, onMounted, onUnmounted, useTemplateRef, watch } from 'vue'

import { cn } from '@/07-shared/utils'

import { L } from './leaflet'
import '@geoman-io/leaflet-geoman-free'
import '@geoman-io/leaflet-geoman-free/dist/leaflet-geoman.css'

import type { LatLng, PolygonMapEditorProps } from './interface'

const props = withDefaults(defineProps<PolygonMapEditorProps>(), {
  center: () => ({ lat: 49.84, lng: 24.03 }),
  zoom: 12,
  color: '#4f46e5',
  readonly: false
})

// v-model: array of polygons, each an array of GPS points (outer ring only).
const model = defineModel<LatLng[][]>({ default: () => [] })

// Vite serves Leaflet's default marker images from hashed URLs — rewire the
// icon paths, otherwise Leaflet resolves them relative to the CSS and 404s.
delete (L.Icon.Default.prototype as any)._getIconUrl
L.Icon.Default.mergeOptions({
  iconRetinaUrl: markerIcon2x,
  iconUrl: markerIcon,
  shadowUrl: markerShadow
})

const mapEl = useTemplateRef<HTMLDivElement>('mapEl')

let map: L.Map | null = null
let group: L.FeatureGroup | null = null
// Guards the model watcher against updates we emitted ourselves.
let internalUpdate = false

function polygonStyle(): L.PathOptions {
  return { color: props.color, weight: 2, fillColor: props.color, fillOpacity: 0.15 }
}

// Serialize every polygon in the group into the v-model shape.
function syncModel(): void {
  if (!group) return

  const paths: LatLng[][] = []
  group.eachLayer((layer) => {
    if (!(layer instanceof L.Polygon)) return
    const rings = layer.getLatLngs()
    const ring = (Array.isArray(rings[0]) ? rings[0] : rings) as L.LatLng[]
    paths.push(ring.map((point) => ({ lat: point.lat, lng: point.lng })))
  })

  internalUpdate = true
  model.value = paths
  nextTick(() => {
    internalUpdate = false
  })
}

function bindLayerEvents(layer: L.Layer): void {
  for (const event of ['pm:edit', 'pm:update', 'pm:dragend', 'pm:markerdragend', 'pm:vertexadded', 'pm:vertexremoved']) {
    layer.on(event, syncModel)
  }
}

// (Re)draw polygons from the model (external updates + initial render).
function renderPolygons(paths: LatLng[][]): void {
  if (!map || !group) return

  group.clearLayers()

  for (const path of paths) {
    if (path.length < 3) continue
    const polygon = L.polygon(
      path.map((point) => [point.lat, point.lng] as [number, number]),
      polygonStyle()
    )
    if (props.readonly) polygon.pm?.setOptions({ allowEditing: false, allowRemoval: false, draggable: false })
    bindLayerEvents(polygon)
    group.addLayer(polygon)
  }
}

onMounted(() => {
  if (!mapEl.value) return

  map = L.map(mapEl.value, {
    center: [props.center.lat, props.center.lng],
    zoom: props.zoom
  })

  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  }).addTo(map)

  group = new L.FeatureGroup()
  group.addTo(map)

  if (!props.readonly) {
    // Built-in Ukrainian locale for tooltips / toolbar titles.
    map.pm.setLang('ua')

    map.pm.addControls({
      position: 'topleft',
      drawPolygon: true,
      editMode: true,
      dragMode: true,
      removalMode: true,
      drawMarker: false,
      drawCircleMarker: false,
      drawPolyline: false,
      drawRectangle: false,
      drawCircle: false,
      drawText: false,
      cutPolygon: false,
      rotateMode: false
    })

    map.pm.setGlobalOptions({
      pathOptions: polygonStyle(),
      templineStyle: { color: props.color },
      hintlineStyle: { color: props.color, dashArray: '5,5' }
    })

    map.on('pm:create', (event) => {
      // Only polygons are enabled; guard anyway.
      if (!(event.layer instanceof L.Polygon)) {
        event.layer.remove()
        return
      }
      event.layer.setStyle(polygonStyle())
      event.layer.remove()
      group?.addLayer(event.layer)
      bindLayerEvents(event.layer)
      syncModel()
    })

    map.on('pm:remove', (event) => {
      if (group?.hasLayer(event.layer)) {
        group.removeLayer(event.layer)
        syncModel()
      }
    })
  }

  renderPolygons(model.value)

  // Fit existing polygons into view when there are any.
  const bounds = group.getBounds()
  if (bounds.isValid()) map.fitBounds(bounds, { padding: [24, 24] })
})

onUnmounted(() => {
  map?.off()
  map?.remove()
  map = null
  group = null
})

// External model changes → re-render layers.
watch(
  () => model.value,
  (paths) => {
    if (internalUpdate) return
    renderPolygons(paths)
  },
  { deep: true }
)

// Restyle live layers when the color prop changes.
watch(
  () => props.color,
  () => {
    if (!group) return
    group.eachLayer((layer) => {
      if (layer instanceof L.Polygon) layer.setStyle(polygonStyle())
    })
    map?.pm.setGlobalOptions({ pathOptions: polygonStyle() })
  }
)
</script>

<template>
  <!-- `isolate z-0` traps Leaflet's internal z-index scale inside the container. -->
  <div :class="cn('isolate z-0 h-96 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 shadow-sm', props.class)">
    <div ref="mapEl" class="h-full w-full" />
  </div>
</template>
