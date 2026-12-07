import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Promocode } from './types'

type TogglePromocodeActiveResponse = {
  ok: true
  result: Promocode
}

async function togglePromocodeActive(id: string) {
  const { post } = useHttpRequest()
  return post<TogglePromocodeActiveResponse>(`/api/crm/promocodes/${id}/toggle-active`, {}, { asJson: true })
}

export { togglePromocodeActive, type TogglePromocodeActiveResponse }
