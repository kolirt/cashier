import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

import type { User } from './types'

type UpdateUserPayload = {
  name: string
  email: string
  password?: string
}

type UpdateUserOptions = {
  form?: ValidationFormSink
}

type UpdateUserResponse = {
  ok: true
  result: User
}

async function updateUser(id: string, payload: UpdateUserPayload, options: UpdateUserOptions = {}) {
  const { put } = useHttpRequest()
  return put<UpdateUserResponse>(`/api/crm/users/${id}`, payload, { asJson: true, form: options.form })
}

export { updateUser, type UpdateUserOptions, type UpdateUserPayload, type UpdateUserResponse }
