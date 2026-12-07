import type { DeliveryMethod } from '@/06-entities/delivery-method'

export interface DeliveryMethodFormProps {
  // Existing record → edit mode (parent is immutable); absent → create mode.
  deliveryMethod?: DeliveryMethod | null
}
