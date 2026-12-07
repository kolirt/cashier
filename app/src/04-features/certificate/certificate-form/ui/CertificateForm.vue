<script lang="ts" setup>
import { useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed } from 'vue'

import { type Certificate, useCreateCertificateAction, useUpdateCertificateAction } from '@/06-entities/certificate'

import { ClientSelect } from '@/06-entities/client'

import { useRegionsQuery } from '@/06-entities/region'

import { useActiveShop } from '@/06-entities/shop'

import { DatePicker, Form, FormTextField, PrimaryButton, Select } from '@/07-shared/ui'
import { formatMoney, fromCents, toCents } from '@/07-shared/utils'

import type { CertificateFormProps } from '../interface'

const props = withDefaults(defineProps<CertificateFormProps>(), {
  certificate: null
})

const emit = defineEmits<{ saved: [certificate: Certificate] }>()

const isEdit = computed(() => Boolean(props.certificate))

const { activeShop, shops } = useActiveShop()

const regionsQuery = useRegionsQuery({ page: 1, perPage: 100 })
const regions = computed(() => regionsQuery.data.value?.items ?? [])

const createCertificate = useCreateCertificateAction()
const updateCertificate = useUpdateCertificateAction()

type CertificateFormPayload = {
  region_id: string | null
  code: string
  nominal: number | string
  // Owner client id — makes the certificate personal; null = bearer certificate.
  client_id: string | null
  // ISO date or null; lives in the payload so ValidationField binds the DatePicker.
  expires_at: string | null
}

const form = useForm<CertificateFormPayload>(
  {
    region_id: props.certificate?.region_id ?? null,
    code: props.certificate?.code ?? '',
    nominal: props.certificate ? fromCents(props.certificate.nominal) : '',
    client_id: props.certificate?.client_id ?? null,
    expires_at: props.certificate?.expires_at ? props.certificate.expires_at.slice(0, 10) : null
  },
  isEdit.value
    ? {}
    : {
        region_id: [required()],
        nominal: [required()]
      }
)


const ownerShop = computed(() => {
  if (props.certificate) {
    const region = regions.value.find((item) => item.id === props.certificate!.region_id)
    return region ? (shops.value.find((shop) => shop.id === region.shop_id) ?? null) : null
  }
  return activeShop.value
})

const regionOptions = computed(() =>
  regions.value
    .filter((region) => region.shop_id === ownerShop.value?.id)
    .map((region) => ({ value: region.id, label: localName(region) }))
)

function localName(record: { name: Record<string, string> }): string {
  const byDefault = ownerShop.value ? record.name[ownerShop.value.default_language] : undefined
  return byDefault ?? Object.values(record.name)[0] ?? '—'
}

const isPending = computed(() => createCertificate.isPending.value || updateCertificate.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  try {
    let response
    const clientId = form.payload.client_id || null

    if (props.certificate) {
      response = await updateCertificate.mutateAsync({
        id: props.certificate.id,
        payload: { code: (form.payload.code ?? '').trim(), expires_at: form.payload.expires_at || null, client_id: clientId },
        form
      })
    } else {
      response = await createCertificate.mutateAsync({
        payload: {
          region_id: form.payload.region_id ?? '',
          code: (form.payload.code ?? '').trim() || null,
          nominal: toCents(form.payload.nominal),
          expires_at: form.payload.expires_at || null,
          client_id: clientId
        },
        form
      })
    }
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <Select
      v-if="!isEdit"
      v-model="form.payload.region_id"
      name="region_id"
      label="Регіон"
      :options="regionOptions"
      placeholder="Оберіть регіон…"
    />

    <div class="flex flex-col gap-1.5">
      <FormTextField v-model="form.payload.code" name="code" label="Код" placeholder="Автоматично, якщо порожньо" class="font-mono" />
      <p v-if="!isEdit" class="text-xs text-slate-400">Залиште порожнім, щоб згенерувати код автоматично.</p>
    </div>

    <FormTextField
      v-if="!isEdit"
      v-model="form.payload.nominal"
      name="nominal"
      label="Номінал, ₴"
      type="number"
      min="0"
      step="0.01"
      placeholder="0,00"
    />

    <div v-else class="grid grid-cols-2 gap-4 rounded-lg border border-slate-200 bg-slate-50/60 p-4">
      <div>
        <p class="text-xs text-slate-500">Номінал</p>
        <p class="text-sm font-medium text-slate-900 tabular-nums">{{ formatMoney(props.certificate?.nominal ?? 0) }}</p>
      </div>
      <div>
        <p class="text-xs text-slate-500">Баланс</p>
        <p class="text-sm font-medium text-slate-900 tabular-nums">{{ formatMoney(props.certificate?.balance ?? 0) }}</p>
      </div>
    </div>

    <div class="flex flex-col gap-1.5">
      <DatePicker v-model="form.payload.expires_at" name="expires_at" label="Діє до" />
      <p class="text-xs text-slate-400">Залиште порожнім для безстрокового сертифіката.</p>
    </div>

    <div class="flex flex-col gap-1.5">
      <ClientSelect v-model="form.payload.client_id" name="client_id" label="Клієнт" :shop-id="ownerShop?.id ?? null" />
      <p class="text-xs text-slate-400">Привʼязує сертифікат до конкретного клієнта. Порожньо — сертифікат на предʼявника.</p>
    </div>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити сертифікат' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
