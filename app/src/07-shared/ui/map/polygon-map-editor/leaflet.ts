import * as L from 'leaflet'

import 'leaflet/dist/leaflet.css'

// Geoman's dist is an IIFE bundle that reads the global `L` at evaluation
// time — Leaflet must be exposed on `window` BEFORE the geoman import runs.
// Importing this module first guarantees the ordering.
declare global {
  interface Window {
    L: typeof L
  }
}

window.L = L

export { L }
