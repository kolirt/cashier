import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { User } from './types'

type LoginPayload = {
  email: string
  password: string
}

type LoginOptions = {
  // Optional validation-kit form sink — 422 `errors` are mapped onto it by http-request.
  form?: ValidationFormSink
}

type LoginResponse = {
  ok: true
  result: User
}

// Sanctum SPA session login. The wrapper fetches the CSRF token before the POST.
async function login(payload: LoginPayload, options: LoginOptions = {}) {
  const { post } = useHttpRequest()
  return post<LoginResponse>('/api/crm/auth/login', payload, { asJson: true, form: options.form })
}

export { login, type LoginOptions, type LoginPayload, type LoginResponse }
