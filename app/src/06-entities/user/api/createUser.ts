import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { User } from './types'

type CreateUserPayload = {
  name: string
  email: string
  password: string
  is_active?: boolean
}

type CreateUserOptions = {
  form?: ValidationFormSink
}

type CreateUserResponse = {
  ok: true
  result: User
}

async function createUser(payload: CreateUserPayload, options: CreateUserOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreateUserResponse>('/api/crm/users', payload, { asJson: true, form: options.form })
}

export { createUser, type CreateUserOptions, type CreateUserPayload, type CreateUserResponse }
