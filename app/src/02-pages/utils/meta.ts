import type { RouteMeta } from 'vue-router'

import { Layouts } from '../config'

// The meta assigned to an UNMATCHED route by the handle404 middleware:
// Error layout + isError404 so an unknown URL self-renders ErrorLayout.
export function getDefaultMeta(): RouteMeta {
  return {
    layout: {
      type: Layouts.Error,
      component: null,
      isError404: true
    },
    middleware: []
  }
}
