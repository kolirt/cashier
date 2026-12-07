import type { Middleware } from '../types'
import { getDefaultMeta } from '../utils'

// Assign default (error) meta to an unmatched route so it self-renders ErrorLayout.
// Registered FIRST in GlobalMiddlewares.
const middleware: Middleware = (to) => {
  if (!Object.keys(to.meta).length) to.meta = getDefaultMeta()
}

export { middleware }
