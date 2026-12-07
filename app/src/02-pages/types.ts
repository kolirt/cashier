import type { Component } from 'vue'
import type { RouteLocationNormalized, RouteMeta } from 'vue-router'

type Middleware = (
  to: RouteLocationNormalized,
  from: RouteLocationNormalized
) => false | void | object | Promise<false | void | object>

type Route = {
  path: string
  name?: string
  component: Component | (() => Promise<Component>)
  meta: RouteMeta
  children?: Route[]
}

export type { Middleware, Route }
