<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import { useCategoriesQuery } from '@/06-entities/category'

import {
  type Promotion,
  type PromotionSchedule,
  useCreatePromotionAction,
  useUpdatePromotionAction
} from '@/06-entities/promotion'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { Form, FormTextField, MultiSelect, PrimaryButton, Select, TranslatableInput } from '@/07-shared/ui'

import type { PromotionFormProps } from '../interface'
import ScheduleEditor from './ScheduleEditor.vue'

const props = withDefaults(defineProps<PromotionFormProps>(), {
  promotion: null
})

const emit = defineEmits<{ saved: [promotion: Promotion] }>()

const isEdit = computed(() => Boolean(props.promotion))

// The shop comes from the global context on create; on edit it is derived
// from the record's fixed region.
const { activeShop, shops } = useActiveShop()

const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createPromotion = useCreatePromotionAction()
const updatePromotion = useUpdatePromotionAction()

type PromotionFormPayload = {
  region_id: string | null
  name: Record<string, string>
  nth: number
  percent: number
  group_key: string
}

const form = useForm<PromotionFormPayload>(
  {
    region_id: props.promotion?.region_id ?? null,
    name: { ...(props.promotion?.name ?? {}) },
    nth: props.promotion?.nth ?? 2,
    percent: props.promotion?.percent ?? 100,
    group_key: props.promotion?.group_key ?? ''
  },
  {
    region_id: [required()],
    nth: [required()],
    percent: [required()]
  }
)

// Relations and the schedule travel outside the validation payload.
const categoryIds = ref<string[]>([...(props.promotion?.category_ids ?? [])])
const schedule = ref<PromotionSchedule | null>(props.promotion?.schedule ?? null)

const ownerShop = computed(() => {
  if (props.promotion) {
    const region = regions.value.find((item) => item.id === props.promotion!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: localName(region) }))
)

const regionId = computed(() => form.payload.region_id ?? undefined)

const categoriesQuery = useCategoriesQuery(() => ({ page: 1, perPage: 100, region_id: regionId.value }))
const categoryOptions = computed(() =>
  (categoriesQuery.data.value?.items ?? []).map((category) => ({ value: category.id, label: localName(category) }))
)

// Switching the global shop context on create invalidates region-bound choices.
watch(ownerShop, () => {
  if (!isEdit.value) form.payload.region_id = null
})

watch(
  () => form.payload.region_id,
  () => {
    if (isEdit.value) return
    categoryIds.value = []
  }
)

const languages = computed(() => {
  if (ownerShop.value) return ownerShop.value.languages
  if (props.promotion) return Object.keys(props.promotion.name)
  return []
})

watch(
  languages,
  (locales) => {
    for (const locale of locales) {
      if (!(locale in form.payload.name)) form.payload.name[locale] = null as unknown as string
    }

    const rules: Record<string, Rule[]> = { region_id: [required()], nth: [required()], percent: [required()] }
    for (const locale of locales) rules[`name.${locale}`] = [required()]
    form.setRules(rules)
  },
  { immediate: true }
)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = ownerShop.value ? record.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const freeAt = computed(() => Number(form.payload.nth ?? 0) || 0)

const isPending = computed(() => createPromotion.isPending.value || updatePromotion.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const name: Record<string, string> = {}
  for (const locale of languages.value) name[locale] = form.payload.name[locale] ?? ''

  const shared = {
    name,
    nth: Number(form.payload.nth ?? 0) || 0,
    percent: Number(form.payload.percent ?? 0) || 0,
    category_ids: categoryIds.value,
    schedule: schedule.value,
    group_key: (form.payload.group_key ?? '').trim() || null
  }

  try {
    const response = props.promotion
      ? await updatePromotion.mutateAsync({ id: props.promotion.id, payload: shared, form })
      : await createPromotion.mutateAsync({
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

    <TranslatableInput
      v-if="languages.length"
      v-model="form.payload.name"
      name="name"
      label="Назва"
      :languages="languages"
      :default-language="ownerShop?.default_language ?? languages[0]"
      placeholder="Назва акції"
    />
    <p v-else class="text-sm text-slate-400">Оберіть магазин у сайдбарі, щоб заповнити назви мовами магазину.</p>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div class="flex flex-col gap-1.5">
        <FormTextField v-model="form.payload.nth" name="nth" label="Кожен N-й товар" type="number" min="2" />
        <p class="text-xs text-slate-400">
          «3+1» — це кожен 4-й.<span v-if="freeAt >= 2"> Зараз знижка діє на {{ freeAt }}-й товар.</span>
        </p>
      </div>

      <div class="flex flex-col gap-1.5">
        <FormTextField v-model="form.payload.percent" name="percent" label="Відсоток знижки" type="number" min="1" max="100" />
        <p class="text-xs text-slate-400">Від 1 до 100. 100% — товар безкоштовний.</p>
      </div>
    </div>

    <div class="flex flex-col gap-1.5">
      <MultiSelect
        v-model="categoryIds"
        label="Категорії"
        :options="categoryOptions"
        :disabled="!form.payload.region_id"
        :placeholder="form.payload.region_id ? 'Оберіть категорії…' : 'Спочатку оберіть регіон'"
      />
      <p class="text-xs text-slate-400">Залиште порожнім, щоб акція діяла на весь кошик.</p>
    </div>

    <div class="flex flex-col gap-1.5">
      <span class="text-sm font-medium text-slate-700">Розклад (щасливі години)</span>
      <ScheduleEditor v-model="schedule" />
    </div>

    <div class="flex flex-col gap-1.5">
      <FormTextField v-model="form.payload.group_key" name="group_key" label="Ключ групи" placeholder="Наприклад: happy-hours" />
      <p class="text-xs text-slate-400">Акції з однаковим ключем рахуються як один кандидат. Залиште порожнім, якщо не потрібно об'єднувати.</p>
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити акцію' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
