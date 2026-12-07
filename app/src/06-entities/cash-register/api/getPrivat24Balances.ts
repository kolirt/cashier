import { useHttpRequest } from '@/07-shared/lib/http-request'

import type { Privat24Balance } from './types'

// 422 when the register has no Privat24 config — the caller decides how to present that.
type GetPrivat24BalancesResponse = {
  ok: true
  result: {
    balances: Privat24Balance[]
  }
}

async function getPrivat24Balances(registerId: string) {
  const { get } = useHttpRequest()
  return get<GetPrivat24BalancesResponse>(`/api/crm/cash-registers/${registerId}/privat24/balances`)
}

export { getPrivat24Balances, type GetPrivat24BalancesResponse }
