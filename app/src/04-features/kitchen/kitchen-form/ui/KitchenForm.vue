<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import { type Kitchen, useCreateKitchenAction, useUpdateKitchenAction } from '@/06-entities/kitchen'

import { type Region, useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import {
  Form,
  FormTextField,
  LocationPickerMap,
  PrimaryButton,
  Select,
  type LocationPickedEvent,
  type PickedLocation
} from '@/07-shared/ui'

import type { KitchenFormProps } from '../interface'

const props = withDefaults(defineProps<KitchenFormProps>(), {
  kitchen: null
})

const emit = defineEmits<{ saved: [kitchen: Kitchen] }>()

const isEdit = computed(() => Boolean(props.kitchen))

// The shop comes from the global context on create; on edit it is derived
// from the record's fixed region.
const { activeShop, shops } = useActiveShop()

// All regions load once; options are narrowed to the owner shop client-side
// (the full set is needed on edit to resolve region → shop).
const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createKitchen = useCreateKitchenAction()
const updateKitchen = useUpdateKitchenAction()

type KitchenFormPayload = {
  region_id: string | null
  name: string
  frontpad_affiliate: number | string | null
  frontpad_point: number | string | null
  glovo_store_id: string | null
  address: string | null
}

const form = useForm<KitchenFormPayload>(
  {
    region_id: props.kitchen?.region_id ?? null,
    name: props.kitchen?.name ?? '',
    frontpad_affiliate: props.kitchen?.frontpad_affiliate ?? null,
    frontpad_point: props.kitchen?.frontpad_point ?? null,
    glovo_store_id: props.kitchen?.glovo_store_id ?? null,
    address: props.kitchen?.address ?? null
  },
  {
    region_id: [required()],
    name: [required()]
  }
)

// The coordinate pair lives on the map marker (draggable / set by address search).
const coordinates = ref<PickedLocation | null>(
  props.kitchen?.coordinates ? { lat: props.kitchen.coordinates.lat, lng: props.kitchen.coordinates.lon } : null
)

const ownerShop = computed(() => {
  if (props.kitchen) {
    const region = regions.value.find((item) => item.id === props.kitchen!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

// The Glovo point id applies to glovo-type shops only.
const isGlovoShop = computed(() => ownerShop.value?.type === 'glovo')

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: regionName(region) }))
)

// Switching the global shop context on create invalidates the chosen region.
watch(ownerShop, () => {
  if (!isEdit.value) form.payload.region_id = null
})

function regionName(region: Region): string {
  const byDefault = ownerShop.value ? region.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(region.name)[0] ?? '—'
}

// An address picked on the map fills the address field (still editable by hand).
function onLocationPicked(location: LocationPickedEvent) {
  if (location.label) form.payload.address = location.label
}

// '' / null → null, otherwise a finite number.
function numOrNull(value: number | string | null): number | null {
  if (value === null || value === '' || value === undefined) return null
  const num = Number(value)
  return Number.isFinite(num) ? num : null
}

function strOrNull(value: string | null): string | null {
  const trimmed = (value ?? '').trim()
  return trimmed === '' ? null : trimmed
}

const isPending = computed(() => createKitchen.isPending.value || updateKitchen.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const shared = {
    name: (form.payload.name ?? '').trim(),
    frontpad_affiliate: numOrNull(form.payload.frontpad_affiliate),
    frontpad_point: numOrNull(form.payload.frontpad_point),
    glovo_store_id: strOrNull(form.payload.glovo_store_id),
    address: strOrNull(form.payload.address),
    lat: coordinates.value?.lat ?? null,
    lon: coordinates.value?.lng ?? null
  }

  try {
    const response = props.kitchen
      ? await updateKitchen.mutateAsync({ id: props.kitchen.id, payload: shared, form })
      : await createKitchen.mutateAsync({
          payload: { region_id: form.payload.region_id ?? '', ...shared },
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
    <Select
      v-model="form.payload.region_id"
      name="region_id"
      label="Регіон"
      :options="regionOptions"
      :disabled="isEdit"
      placeholder="Оберіть регіон…"
    />

    <FormTextField v-model="form.payload.name" name="name" label="Назва" placeholder="Назва кухні" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <FormTextField
        v-model="form.payload.frontpad_affiliate"
        name="frontpad_affiliate"
        label="Frontpad affiliate"
        type="number"
        placeholder="—"
      />
      <FormTextField
        v-model="form.payload.frontpad_point"
        name="frontpad_point"
        label="Frontpad point"
        type="number"
        placeholder="—"
      />
    </div>

    <FormTextField
      v-if="isGlovoShop"
      v-model="form.payload.glovo_store_id"
      name="glovo_store_id"
      label="Glovo store ID"
      placeholder="Ідентифікатор точки на боці Glovo"
    />
    <p v-if="isGlovoShop" class="-mt-3 text-xs text-slate-400">
      З цим ідентифікатором Glovo надсилає замовлення точки — він має збігатися зі store_id вебхука Glovo.
    </p>

    <FormTextField v-model="form.payload.address" name="address" label="Адреса" placeholder="Адреса кухні" />

    <div class="flex flex-col gap-1.5">
      <span class="text-sm font-medium text-slate-700">Розташування на карті</span>
      <LocationPickerMap v-model="coordinates" @picked="onLocationPicked" />
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити кухню' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
