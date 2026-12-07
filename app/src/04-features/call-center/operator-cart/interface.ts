import type { CallCenterClientAddress, OperatorOrderResult } from '@/06-entities/call-center'

export interface OperatorCartPanelProps {
  phone: string
  // Name for a brand-new client (client === null on the card); ignored for an existing client.
  firstName?: string
  clientId?: string | null
  // Set when the operator clicks a saved address in the client card — prefills the address block.
  prefillAddress?: CallCenterClientAddress | null
}

export interface OperatorCartPanelEmits {
  placed: [order: OperatorOrderResult]
}
