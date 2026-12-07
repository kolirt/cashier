<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { refDebounced } from '@vueuse/core'
import { MinusIcon, PlusIcon, Trash2Icon } from 'lucide-vue-next'
import { computed, ref, watch } from 'vue'

import {
  type CallCenterCartItem,
  type CartCalcResult,
  type ManualDiscountInput,
  type OperatorOrderDeliveryType,
  type PlaceOperatorOrderPayload,
  useCalcCartAction,
  usePlaceOrderAction
} from '@/06-entities/call-center'

import { useCitiesQuery } from '@/06-entities/city'

import { usePaymentMethodsQuery } from '@/06-entities/payment-method'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Checkbox, DatePicker, Form, FormTextField, FormTextarea, PrimaryButton, Select, TimeField } from '@/07-shared/ui'
import { formatMoney } from '@/07-shared/utils'

import type { OperatorCartPanelEmits, OperatorCartPanelProps } from '../interface'
import ProductPicker from './ProductPicker.vue'

const props = withDefaults(defineProps<OperatorCartPanelProps>(), {
  firstName: '',
  clientId: null,
  prefillAddress: null
})

const emit = defineEmits<OperatorCartPanelEmits>()

const DISCOUNT_SOURCE_LABELS: Record<NonNullable<CartCalcResult['discount_source']> | 'none', string> = {
  manual: 'Ручна знижка',
  fixed_price: 'Фіксована ціна',
  promotion: 'Акція',
  promocode: 'Промокод',
  none: '—'
}

const DELIVERY_TYPE_OPTIONS: { value: OperatorOrderDeliveryType; label: string }[] = [
  { value: 'now', label: 'Зараз' },
  { value: 'preorder', label: 'Передзамовлення' }
]

const DISCOUNT_TYPE_OPTIONS = [
  { value: 'none', label: 'Без знижки' },
  { value: 'sale', label: 'Знижка, %' },
  { value: 'personal_sale', label: 'Персональна знижка, %' },
  { value: 'sale_amount', label: 'Сума, ₴' }
]

type DiscountTypeOption = 'none' | 'sale' | 'personal_sale' | 'sale_amount'

type CartLine = {
  variationId: string
  productName: string
  variationLabel: string
  // Kopecks, captured at add-time as a fallback while the live calc preview is pending.
  basePrice: number
  quantity: number
}

type CartFormPayload = {
  payment_method_id: string | null
  delivery_type: OperatorOrderDeliveryType
  delivery_date: string | null
  delivery_time: string | null
  promocode: string
  need_receipt: boolean
  person_count: number | string
  city_id: string | null
  street: string
  house: string
  flat: string
  porch: string
  code: string
  floor: string
  comment: string
  discount_type: DiscountTypeOption
  discount_value: number | string
  discount_reason: string
}

const { activeShopId, activeShop } = useActiveShop()

const form = useForm<CartFormPayload>(
  {
    payment_method_id: null,
    delivery_type: 'now',
    delivery_date: null,
    delivery_time: null,
    promocode: '',
    need_receipt: false,
    person_count: 1,
    city_id: null,
    street: '',
    house: '',
    flat: '',
    porch: '',
    code: '',
    floor: '',
    comment: '',
    discount_type: 'none',
    discount_value: '',
    discount_reason: ''
  },
  { payment_method_id: [required()] }
)

// Conditional requirements (preorder scheduling, manual-discount reason) mirror the
// dynamic setRules pattern used elsewhere (see PromotionForm) — recomputed on change.
watch(
  [() => form.payload.delivery_type, () => form.payload.discount_type],
  ([deliveryType, discountType]) => {
    const rules: Record<string, Rule[]> = { payment_method_id: [required()] }
    if (deliveryType === 'preorder') {
      rules.delivery_date = [required()]
      rules.delivery_time = [required()]
    }
    if (discountType !== 'none') {
      rules.discount_value = [required()]
      rules.discount_reason = [required()]
    }
    form.setRules(rules)
  },
  { immediate: true }
)

const regionsQuery = useRegionsQuery(() => ({ shop_id: activeShopId.value || undefined, perPage: 100, is_active: true }))
// A single implicit region is enough for the operator flow — no extra Select clutters the cart
// (mirrors the "no shop select inside forms" convention: context stays implicit where possible).
const regionId = computed(() => regionsQuery.data.value?.items[0]?.id ?? null)

const citiesQuery = useCitiesQuery(() => ({ shop_id: activeShopId.value || undefined, perPage: 100, is_active: true }))
const cityOptions = computed(() =>
  (citiesQuery.data.value?.items ?? []).map((city) => ({ value: city.id, label: localName(city) }))
)

const paymentMethodsQuery = usePaymentMethodsQuery(() => ({
  shop_id: activeShopId.value || undefined,
  perPage: 100,
  is_active: true
}))
const paymentMethodOptions = computed(() =>
  (paymentMethodsQuery.data.value?.items ?? []).map((method) => ({ value: method.id, label: localName(method) }))
)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = activeShop.value ? record.name[activeShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const defaultLanguage = computed(() => activeShop.value?.default_language ?? 'uk')

// ── cart lines ──────────────────────────────────────────────────────────────
const cartLines = ref<CartLine[]>([])

function onAddProduct(payload: { variationId: string; productName: string; variationLabel: string; unitPrice: number }): void {
  const existing = cartLines.value.find((line) => line.variationId === payload.variationId)
  if (existing) {
    existing.quantity += 1
    return
  }
  cartLines.value = [
    ...cartLines.value,
    {
      variationId: payload.variationId,
      productName: payload.productName,
      variationLabel: payload.variationLabel,
      basePrice: payload.unitPrice,
      quantity: 1
    }
  ]
}

function changeQuantity(variationId: string, delta: number): void {
  const line = cartLines.value.find((item) => item.variationId === variationId)
  if (!line) return
  const next = line.quantity + delta
  if (next <= 0) {
    removeLine(variationId)
    return
  }
  line.quantity = next
}

function removeLine(variationId: string): void {
  cartLines.value = cartLines.value.filter((item) => item.variationId !== variationId)
}

function calcLineDisplay(line: CartLine): { unitPrice: number; total: number } {
  const calcLine = calcResult.value?.items.find((item) => item.variation_id === line.variationId)
  if (calcLine) return { unitPrice: calcLine.unit_price, total: calcLine.total }
  return { unitPrice: line.basePrice, total: line.basePrice * line.quantity }
}

// ── manual discount ──────────────────────────────────────────────────────────
function buildManualDiscount(): ManualDiscountInput | undefined {
  const type = form.payload.discount_type
  if (type === 'none') return undefined

  const value = Number(form.payload.discount_value) || 0
  const reason = (form.payload.discount_reason ?? '').trim() || undefined
  const manual: ManualDiscountInput = { reason }
  if (type === 'sale') manual.sale = value
  if (type === 'personal_sale') manual.personal_sale = value
  if (type === 'sale_amount') manual.sale_amount = value
  return manual
}

// ── address ──────────────────────────────────────────────────────────────────
watch(
  () => props.prefillAddress,
  (address) => {
    if (!address) return
    form.payload.city_id = address.city_id
    form.payload.street = address.street ?? ''
    form.payload.house = address.house ?? ''
    form.payload.flat = address.flat ?? ''
    form.payload.porch = address.porch ?? ''
    form.payload.code = address.code ?? ''
    form.payload.floor = address.floor ?? ''
    form.payload.comment = address.comment ?? ''
  }
)

const hasAddress = computed(() => Boolean(form.payload.city_id || (form.payload.street ?? '').trim() || (form.payload.house ?? '').trim()))

function buildAddress() {
  if (!hasAddress.value) return undefined
  return {
    city_id: form.payload.city_id ?? undefined,
    street: (form.payload.street ?? '').trim() || undefined,
    house: (form.payload.house ?? '').trim() || undefined,
    flat: (form.payload.flat ?? '').trim() || undefined,
    porch: (form.payload.porch ?? '').trim() || undefined,
    code: (form.payload.code ?? '').trim() || undefined,
    floor: (form.payload.floor ?? '').trim() || undefined,
    comment: (form.payload.comment ?? '').trim() || undefined
  }
}

// ── live calc preview (debounced) ────────────────────────────────────────────
const calcAction = useCalcCartAction()
const calcResult = ref<CartCalcResult | null>(null)

const calcTrigger = computed(() =>
  JSON.stringify({
    items: cartLines.value.map((line) => ({ variation_id: line.variationId, quantity: line.quantity })),
    discount_type: form.payload.discount_type,
    discount_value: form.payload.discount_value,
    promocode: form.payload.promocode
  })
)
const debouncedTrigger = refDebounced(calcTrigger, 500)

watch(debouncedTrigger, async () => {
  if (!activeShopId.value || cartLines.value.length === 0) {
    calcResult.value = null
    return
  }

  try {
    const response = await calcAction.mutateAsync({
      shop_id: activeShopId.value,
      region_id: regionId.value ?? undefined,
      items: cartLines.value.map((line): CallCenterCartItem => ({ variation_id: line.variationId, quantity: line.quantity })),
      manual: buildManualDiscount(),
      promocode: (form.payload.promocode ?? '').trim() || undefined
    })
    calcResult.value = response.result
  } catch {
    calcResult.value = null
  }
})

const subtotal = computed(
  () => calcResult.value?.subtotal ?? cartLines.value.reduce((sum, line) => sum + line.basePrice * line.quantity, 0)
)
const discount = computed(() => calcResult.value?.discount ?? 0)
const total = computed(() => calcResult.value?.total ?? subtotal.value)
const discountSourceLabel = computed(() => DISCOUNT_SOURCE_LABELS[calcResult.value?.discount_source ?? 'none'])

// ── submit ───────────────────────────────────────────────────────────────────
const placeOrder = usePlaceOrderAction()

const canSubmit = computed(
  () => cartLines.value.length > 0 && Boolean(props.phone) && Boolean(activeShopId.value) && !placeOrder.isPending.value
)

async function onSubmit(): Promise<void> {
  try {
    await form.validate()
  } catch {
    return
  }
  if (!activeShopId.value || cartLines.value.length === 0 || !props.phone) return

  const manual = buildManualDiscount()

  const payload: PlaceOperatorOrderPayload = {
    shop_id: activeShopId.value,
    region_id: regionId.value ?? undefined,
    items: cartLines.value.map((line) => ({ variation_id: line.variationId, quantity: line.quantity })),
    customer: {
      phone: props.phone,
      first_name: props.clientId ? undefined : props.firstName.trim() || undefined
    },
    payment_method_id: form.payload.payment_method_id ?? '',
    delivery: {
      type: form.payload.delivery_type ?? 'now',
      date: form.payload.delivery_date ?? undefined,
      time: form.payload.delivery_time ?? undefined
    },
    address: buildAddress(),
    manual: manual ? { ...manual, reason: (form.payload.discount_reason ?? '').trim() } : undefined,
    promocode: (form.payload.promocode ?? '').trim() || undefined,
    client_id: props.clientId ?? undefined,
    need_receipt: form.payload.need_receipt ?? false,
    person_count: Number(form.payload.person_count) || 1
  }

  try {
    const response = await placeOrder.mutateAsync({ payload, form })
    emit('placed', response.result)
    resetCart()
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}

// Checkbox's model is a plain `boolean`; the validation-kit payload types every field
// as `T | null`, so this bridges the two without loosening the Checkbox's own contract.
const needReceipt = computed<boolean>({
  get: () => form.payload.need_receipt ?? false,
  set: (value) => {
    form.payload.need_receipt = value
  }
})

function resetCart(): void {
  cartLines.value = []
  calcResult.value = null
  form.payload.promocode = ''
  form.payload.need_receipt = false
  form.payload.person_count = 1
  form.payload.discount_type = 'none'
  form.payload.discount_value = ''
  form.payload.discount_reason = ''
}
</script>

<template>
  <Form :form="form" @submit="onSubmit" class="flex flex-col gap-6">
    <section class="flex flex-col gap-3">
      <h2 class="text-sm font-semibold text-slate-900">Товари</h2>

      <div v-if="activeShopId" class="rounded-lg border border-slate-200 bg-slate-50/60 p-3">
        <ProductPicker :shop-id="activeShopId" :default-language="defaultLanguage" @add="onAddProduct" />
      </div>
      <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб додавати товари.</p>

      <div v-if="cartLines.length > 0" class="flex flex-col gap-1.5">
        <div
          v-for="line in cartLines"
          :key="line.variationId"
          class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2"
        >
          <div class="flex min-w-0 flex-col">
            <span class="truncate text-sm font-medium text-slate-900">{{ line.productName }}</span>
            <span class="text-xs text-slate-500">{{ line.variationLabel }} · {{ formatMoney(calcLineDisplay(line).unitPrice) }}</span>
          </div>

          <div class="flex shrink-0 items-center gap-2">
            <button
              type="button"
              aria-label="Зменшити кількість"
              class="flex size-8 cursor-pointer items-center justify-center rounded-md border border-slate-300 text-slate-600 transition-colors hover:bg-slate-100 active:scale-95"
              @click="changeQuantity(line.variationId, -1)"
            >
              <MinusIcon :size="14" />
            </button>
            <span class="w-6 text-center text-sm font-medium tabular-nums">{{ line.quantity }}</span>
            <button
              type="button"
              aria-label="Збільшити кількість"
              class="flex size-8 cursor-pointer items-center justify-center rounded-md border border-slate-300 text-slate-600 transition-colors hover:bg-slate-100 active:scale-95"
              @click="changeQuantity(line.variationId, 1)"
            >
              <PlusIcon :size="14" />
            </button>
            <span class="w-20 text-right text-sm font-semibold text-slate-900 tabular-nums">
              {{ formatMoney(calcLineDisplay(line).total) }}
            </span>
            <button
              type="button"
              aria-label="Видалити товар з кошика"
              class="flex size-8 cursor-pointer items-center justify-center rounded-md text-rose-500 transition-colors hover:bg-rose-50 active:scale-95"
              @click="removeLine(line.variationId)"
            >
              <Trash2Icon :size="15" />
            </button>
          </div>
        </div>
      </div>
      <p v-else class="rounded-lg border border-dashed border-slate-300 py-6 text-center text-sm text-slate-400">
        Кошик порожній — додайте товари вище.
      </p>
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Select
        v-model="form.payload.discount_type"
        name="discount_type"
        label="Ручна знижка"
        :options="DISCOUNT_TYPE_OPTIONS"
      />
      <FormTextField
        v-if="form.payload.discount_type !== 'none'"
        v-model="form.payload.discount_value"
        name="discount_value"
        type="number"
        min="0"
        :label="form.payload.discount_type === 'sale_amount' ? 'Сума знижки, ₴' : 'Розмір знижки, %'"
        :placeholder="form.payload.discount_type === 'sale_amount' ? '0,00' : '0'"
      />
    </section>

    <FormTextarea
      v-if="form.payload.discount_type !== 'none'"
      v-model="form.payload.discount_reason"
      name="discount_reason"
      label="Причина знижки"
      :rows="2"
      placeholder="Обовʼязково для ручної знижки"
    />

    <FormTextField v-model="form.payload.promocode" name="promocode" label="Промокод" placeholder="Необовʼязково" />

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Select
        v-model="form.payload.payment_method_id"
        name="payment_method_id"
        label="Спосіб оплати"
        :options="paymentMethodOptions"
        placeholder="Оберіть спосіб оплати…"
      />

      <Select
        v-model="form.payload.delivery_type"
        name="delivery_type"
        label="Доставка"
        :options="DELIVERY_TYPE_OPTIONS"
      />
    </section>

    <section v-if="form.payload.delivery_type === 'preorder'" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <DatePicker v-model="form.payload.delivery_date" name="delivery_date" label="Дата" />
      <TimeField v-model="form.payload.delivery_time" name="delivery_time" label="Час" />
    </section>

    <section class="flex flex-col gap-3">
      <h2 class="text-sm font-semibold text-slate-900">Адреса доставки</h2>
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <Select v-model="form.payload.city_id" name="city_id" label="Місто" :options="cityOptions" placeholder="Оберіть місто…" clearable clear-label="Без міста" />
        <FormTextField v-model="form.payload.street" name="street" label="Вулиця" />
        <FormTextField v-model="form.payload.house" name="house" label="Будинок" />
        <FormTextField v-model="form.payload.flat" name="flat" label="Квартира" />
        <FormTextField v-model="form.payload.porch" name="porch" label="Під'їзд" />
        <FormTextField v-model="form.payload.floor" name="floor" label="Поверх" />
        <FormTextField v-model="form.payload.code" name="code" label="Код домофону" />
      </div>
      <FormTextarea v-model="form.payload.comment" name="comment" label="Коментар до адреси" :rows="2" />
    </section>

    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <FormTextField v-model="form.payload.person_count" name="person_count" type="number" min="1" label="Кількість персон" />
      <div class="flex items-end pb-2.5">
        <Checkbox v-model="needReceipt">Потрібен чек</Checkbox>
      </div>
    </section>

    <section class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
      <div class="flex items-center justify-between text-sm text-slate-600">
        <span>Проміжна сума</span>
        <span class="tabular-nums">{{ formatMoney(subtotal) }}</span>
      </div>
      <div class="flex items-center justify-between text-sm text-slate-600">
        <span>Знижка<span v-if="discount > 0" class="text-slate-400"> · {{ discountSourceLabel }}</span></span>
        <span class="tabular-nums" :class="discount > 0 ? 'text-emerald-600' : ''">−{{ formatMoney(discount) }}</span>
      </div>
      <div class="flex items-center justify-between border-t border-slate-200 pt-2 text-base font-semibold text-slate-900">
        <span>Разом</span>
        <span class="tabular-nums">{{ formatMoney(total) }}</span>
      </div>
    </section>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :disabled="!canSubmit" :loading="placeOrder.isPending.value">
          Оформити замовлення
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
