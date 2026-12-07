import { type ValidationFormSink, useHttpRequest } from '@/07-shared/lib/http-request'

type DebitBalancePayload = {
  // Kopecks (integer), >= 1.
  amount: number
  note?: string | null
}

type DebitBalanceOptions = {
  form?: ValidationFormSink
}

type DebitBalanceResponse = {
  ok: true
  result: {
    client_id: string
    balance_type_id: string
    balance: number
  }
}

// Insufficient balance answers 400 — surfaced via the toast handler.
async function debitBalance(clientId: string, balanceTypeId: string, payload: DebitBalancePayload, options: DebitBalanceOptions = {}) {
  const { post } = useHttpRequest()
  return post<DebitBalanceResponse>(`/api/crm/clients/${clientId}/balances/${balanceTypeId}/debit`, payload, {
    asJson: true,
    form: options.form
  })
}

export { debitBalance, type DebitBalanceOptions, type DebitBalancePayload, type DebitBalanceResponse }
