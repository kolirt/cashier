import type { Component } from 'vue'

import type { Middleware } from '../types'

// Glob path is relative to THIS file (02-pages/global-middlewares → ../layouts).
const imports = import.meta.glob('../layouts/*.vue', { import: 'default' })

// Resolve the layout component from the enum value on route meta.
const middleware: Middleware = async (to) => {
  const loader = imports[`../layouts/${to.meta.layout.type}.vue`]
  if (loader) to.meta.layout.component = (await loader()) as Component
}

export { middleware }
