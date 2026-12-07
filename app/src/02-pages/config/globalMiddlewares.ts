import { closeModalsMiddleware, handle404Middleware, layoutMiddleware } from '../global-middlewares'

// Order matters: handle404 fills empty meta FIRST, then the layout resolver, then guards.
export const GlobalMiddlewares = [handle404Middleware, layoutMiddleware, closeModalsMiddleware]
