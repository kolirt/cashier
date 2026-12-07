import type { PaymentMethod } from '@/06-entities/payment-method'

export interface PaymentMethodFormProps {
  // Existing record → edit mode (parent is immutable); absent → create mode.
  paymentMethod?: PaymentMethod | null
}
