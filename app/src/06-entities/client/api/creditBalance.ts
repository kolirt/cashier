import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

type CreditBalancePayload = {
  // Kopecks (integer), >= 1.
  amount: number
  note?: string | null
}

type CreditBalanceOptions = {
  form?: ValidationFormSink
}

type CreditBalanceResponse = {
  ok: true
  result: {
    client_id: string
    balance_type_id: string
    balance: number
  }
}

async function creditBalance(clientId: string, balanceTypeId: string, payload: CreditBalancePayload, options: CreditBalanceOptions = {}) {
  const { post } = useHttpRequest()
  return post<CreditBalanceResponse>(`/api/crm/clients/${clientId}/balances/${balanceTypeId}/credit`, payload, {
    asJson: true,
    form: options.form
  })
}

export { creditBalance, type CreditBalanceOptions, type CreditBalancePayload, type CreditBalanceResponse }
