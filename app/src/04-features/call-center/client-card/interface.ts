import type { CallCenterClientAddress } from '@/06-entities/call-center'

export interface ClientCardPanelProps {
  shopId: string | null
}

export interface ClientCardPanelEmits {
  'select-address': [address: CallCenterClientAddress]
}
