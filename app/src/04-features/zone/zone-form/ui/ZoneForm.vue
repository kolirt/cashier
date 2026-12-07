<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import { useKitchensQuery } from '@/06-entities/kitchen'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { type Zone, useCreateZoneAction, useUpdateZoneAction } from '@/06-entities/zone'

import {
  type LatLng,
  Checkbox,
  ColorPicker,
  Form,
  FormTextField,
  PolygonMapEditor,
  PrimaryButton,
  Select
} from '@/07-shared/ui'
import { fromCents, toCents } from '@/07-shared/utils'

import type { ZoneFormProps } from '../interface'

const DEFAULT_COLOR = '#4f46e5'

const props = withDefaults(defineProps<ZoneFormProps>(), {
  zone: null
})

const emit = defineEmits<{ saved: [zone: Zone] }>()

const isEdit = computed(() => Boolean(props.zone))

// The shop comes from the global context on create; on edit it is derived
// from the record's fixed kitchen → region chain. The region → kitchen cascade stays local.
const { activeShop, shops } = useActiveShop()

const regionId = ref<string | null>(null)

// All regions load once; options are narrowed to the owner shop client-side
// (the full set is needed on edit to resolve the kitchen → region → shop chain).
const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const kitchensQuery = useKitchensQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value || undefined }))
const kitchens = computed(() => kitchensQuery.data.value?.items ?? [])

const createZone = useCreateZoneAction()
const updateZone = useUpdateZoneAction()

type ZoneFormPayload = {
  kitchen_id: string | null
  name: string
  paths: LatLng[][]
  // Amounts are edited in hryvnias here; converted to kopecks on submit.
  delivery_price: number | string
  min_order_amount: number | string
  free_delivery_from: number | string
}

const enableFreeDelivery = ref<boolean>(props.zone?.free_delivery_from != null)

// Polygon display color; always a hex, `DEFAULT_COLOR` maps to null on the API.
const color = ref<string>(props.zone?.color ?? DEFAULT_COLOR)

const form = useForm<ZoneFormPayload>(
  {
    kitchen_id: props.zone?.kitchen_id ?? null,
    name: props.zone?.name ?? '',
    paths: props.zone ? props.zone.paths.map((ring) => ring.map((point) => ({ ...point }))) : [],
    delivery_price: props.zone ? fromCents(props.zone.delivery_price) : 0,
    min_order_amount: props.zone ? fromCents(props.zone.min_order_amount) : 0,
    free_delivery_from: props.zone?.free_delivery_from != null ? fromCents(props.zone.free_delivery_from) : ''
  },
  {
    kitchen_id: [required()],
    name: [required()]
  }
)

const ownerShop = computed(() => {
  if (props.zone) {
    const region = regionId.value ? (regions.value.find((item) => item.id === regionId.value) ?? null) : null
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

// Edit mode: derive the region from the fixed kitchen once kitchens load.
watch([kitchens, () => form.payload.kitchen_id], () => {
  if (isEdit.value && !regionId.value && form.payload.kitchen_id) {
    const kitchen = kitchens.value.find((item) => item.id === form.payload.kitchen_id)
    if (kitchen) regionId.value = kitchen.region_id
  }
})

// Create mode: an upstream change invalidates the downstream selection.
watch(
  () => activeShop.value?.id,
  () => {
    if (!isEdit.value) {
      regionId.value = null
      form.payload.kitchen_id = null
    }
  }
)
watch(regionId, () => {
  if (!isEdit.value) form.payload.kitchen_id = null
})

// PolygonMapEditor needs a strict LatLng[][]; useForm widens the payload to deeply nullable,
// so bridge it through a typed writable computed.
const pathsModel = computed<LatLng[][]>({
  get: () => (form.payload.paths ?? []) as LatLng[][],
  set: (value) => {
    form.payload.paths = value
  }
})

function regionName(region: Region): string {
  const byDefault = ownerShop.value ? region.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(region.name)[0] ?? '—'
}

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: regionName(region) }))
)
const kitchenOptions = computed(() => kitchens.value.map((kitchen) => ({ value: kitchen.id, label: kitchen.name })))

const isPending = computed(() => createZone.isPending.value || updateZone.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const shared = {
    name: (form.payload.name ?? '').trim(),
    paths: pathsModel.value,
    color: color.value === DEFAULT_COLOR ? null : color.value,
    delivery_price: toCents(form.payload.delivery_price),
    min_order_amount: toCents(form.payload.min_order_amount),
    free_delivery_from: enableFreeDelivery.value ? toCents(form.payload.free_delivery_from) : null
  }

  try {
    const response = props.zone
      ? await updateZone.mutateAsync({ id: props.zone.id, payload: shared, form })
      : await createZone.mutateAsync({
          payload: { kitchen_id: form.payload.kitchen_id ?? '', ...shared },
          form
        })
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <Select
        v-model="regionId"
        label="Регіон"
        :options="regionOptions"
        :disabled="isEdit"
        placeholder="Оберіть регіон…"
      />

      <Select
        v-model="form.payload.kitchen_id"
        name="kitchen_id"
        label="Кухня"
        :options="kitchenOptions"
        :disabled="isEdit || !regionId"
        :placeholder="regionId ? 'Оберіть кухню…' : 'Спочатку оберіть регіон'"
      />
    </div>

    <FormTextField v-model="form.payload.name" name="name" label="Назва" placeholder="Назва зони" />

    <ColorPicker v-model="color" name="color" label="Колір полігонів" />

    <div class="flex flex-col gap-1.5">
      <span class="text-sm font-medium text-slate-700">Полігони доставки</span>
      <PolygonMapEditor v-model="pathsModel" :color="color" class="h-96 w-full" />
      <p class="text-xs text-slate-400">Намалюйте один або декілька полігонів (мінімум 3 точки на кожен).</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <FormTextField
        v-model="form.payload.delivery_price"
        name="delivery_price"
        label="Ціна доставки, ₴"
        type="number"
        placeholder="0"
      />
      <FormTextField
        v-model="form.payload.min_order_amount"
        name="min_order_amount"
        label="Мінімальна сума замовлення, ₴"
        type="number"
        placeholder="0"
      />
    </div>

    <div class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-slate-50 p-4">
      <Checkbox v-model="enableFreeDelivery" label-class="font-medium text-slate-700">
        Безкоштовна доставка від суми
      </Checkbox>
      <FormTextField
        v-if="enableFreeDelivery"
        v-model="form.payload.free_delivery_from"
        name="free_delivery_from"
        label="Сума для безкоштовної доставки, ₴"
        type="number"
        placeholder="0"
      />
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити зону' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
