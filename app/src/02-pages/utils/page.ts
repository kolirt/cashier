import type { RouteMeta } from 'vue-router'

import { RouteNames } from '@/07-shared/config'

import { Layouts } from '../config'
import type { Route } from '../types'

// name is RouteNames-constrained; meta is fully reset (no leftover error fields);
// metaOverrides deep-merges layout instead of replacing it.
export function page(
  path: string,
  name: RouteNames,
  component: Route['component'],
  metaOverrides: Partial<RouteMeta> = {}
): Route {
  const meta: RouteMeta = {
    layout: { type: Layouts.Default, component: null, isError404: false },
    middleware: []
  }
  const { layout, ...rest } = metaOverrides
  Object.assign(meta, rest)
  if (layout) Object.assign(meta.layout, layout)

  return { path: `/${path}`, name, component, meta }
}
