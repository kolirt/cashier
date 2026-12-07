// A weekly schedule: ISO weekday ("1"=Mon … "7"=Sun) → list of time windows.
type PromotionSchedule = Record<string, Array<{ from: string; to: string }>>

type Promotion = {
  id: string
  region_id: string
  name: Record<string, string>
  // «Every N-th» — the free item count (>= 2). E.g. nth=4 means "3+1".
  nth: number
  // Discount percent applied to the N-th item (1..100).
  percent: number
  // Empty = the whole cart qualifies.
  category_ids: string[]
  // null = always active (no happy-hours restriction).
  schedule: PromotionSchedule | null
  // Promotions sharing a key count as a single candidate.
  group_key: string | null
  is_active: boolean
  createdAt: string
  updatedAt: string
}

type PromotionsListMeta = {
  total: number
  page: number
  perPage: number
  lastPage: number
}

export type { Promotion, PromotionSchedule, PromotionsListMeta }
