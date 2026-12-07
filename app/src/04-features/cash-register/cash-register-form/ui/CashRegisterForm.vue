<script lang="ts" setup>
import { type Rule, useForm } from '@kolirt/vue-validation-kit'
import { required } from '@kolirt/vue-validation-kit/rules'
import { computed, ref, watch } from 'vue'

import {
  type CashRegister,
  useCreateCashRegisterAction,
  useUpdateCashRegisterAction
} from '@/06-entities/cash-register'

import { useShopsQuery } from '@/06-entities/shop'

import { Checkbox, Form, FormTextField, PrimaryButton, Select } from '@/07-shared/ui'

import type { CashRegisterFormProps } from '../interface'

const props = withDefaults(defineProps<CashRegisterFormProps>(), {
  cashRegister: null
})

const emit = defineEmits<{ saved: [cashRegister: CashRegister] }>()

const isEdit = computed(() => Boolean(props.cashRegister))

const createCashRegister = useCreateCashRegisterAction()
const updateCashRegister = useUpdateCashRegisterAction()

const shopsQuery = useShopsQuery({ page: 1, perPage: 100 })
const shopOptions = computed(() => shopsQuery.data.value?.items.map((shop) => ({ value: shop.id, label: shop.name })) ?? [])

type CashRegisterFormPayload = {
  name: string
  shop_id: string | null
  // Checkbox secrets — write-only; empty on edit means "keep the stored config".
  checkbox_login: string
  checkbox_password: string
  checkbox_license_key: string
  // Privat24 secret — write-only; empty token on edit means "keep the stored config".
  privat24_token: string
  privat24_proxy: string
}

const form = useForm<CashRegisterFormPayload>(
  {
    name: props.cashRegister?.name ?? '',
    shop_id: props.cashRegister?.shop_id ?? null,
    checkbox_login: '',
    checkbox_password: '',
    checkbox_license_key: '',
    privat24_token: '',
    privat24_proxy: ''
  },
  { name: [required()] }
)

// Booleans are validated-kit-nullable inside form.payload — Checkbox needs a plain
// boolean model, so these live as plain refs and are merged into the submit payload.
const isProduction = ref(props.cashRegister?.is_production ?? false)
const enableCash = ref(props.cashRegister?.enable_cash ?? false)
const enableEmailNotification = ref(props.cashRegister?.enable_email_notification ?? false)
const enableSmsNotification = ref(props.cashRegister?.enable_sms_notification ?? false)
const isActive = ref(props.cashRegister?.is_active ?? true)

// All three Checkbox fields form one secret bundle — the backend expects a full object,
// so once ANY of the three is touched, all three become required client-side.
const hasAnyCheckboxField = computed(
  () =>
    Boolean((form.payload.checkbox_login ?? '').trim()) ||
    Boolean((form.payload.checkbox_password ?? '').trim()) ||
    Boolean((form.payload.checkbox_license_key ?? '').trim())
)

watch(
  hasAnyCheckboxField,
  (hasFields) => {
    const rules: Record<string, Rule[]> = { name: [required()] }
    if (hasFields) {
      rules.checkbox_login = [required()]
      rules.checkbox_password = [required()]
      rules.checkbox_license_key = [required()]
    }
    form.setRules(rules)
  },
  { immediate: true }
)

// Builds the checkbox_config payload fragment: undefined = keep the stored config
// (create: no config at all); the object is sent only once at least one field is filled.
function buildCheckboxConfigPayload() {
  if (!hasAnyCheckboxField.value) return undefined

  return {
    login: (form.payload.checkbox_login ?? '').trim(),
    password: (form.payload.checkbox_password ?? '').trim(),
    license_key: (form.payload.checkbox_license_key ?? '').trim()
  }
}

// Builds the privat24_config payload fragment: undefined = keep the stored config
// (create: no config at all); sent only once a token is entered — proxy is optional.
function buildPrivat24ConfigPayload() {
  const token = (form.payload.privat24_token ?? '').trim()
  if (!token) return undefined

  const proxy = (form.payload.privat24_proxy ?? '').trim()
  return { token, ...(proxy ? { proxy } : {}) }
}

const isPending = computed(() => createCashRegister.isPending.value || updateCashRegister.isPending.value)

async function onSubmit() {
  try {
    await form.validate()
  } catch {
    return
  }

  const shared = {
    name: (form.payload.name ?? '').trim(),
    is_production: isProduction.value,
    enable_cash: enableCash.value,
    enable_email_notification: enableEmailNotification.value,
    enable_sms_notification: enableSmsNotification.value,
    shop_id: form.payload.shop_id || null,
    // is_active is not editable on create — new registers start active.
    is_active: props.cashRegister ? isActive.value : true,
    checkbox_config: buildCheckboxConfigPayload(),
    privat24_config: buildPrivat24ConfigPayload()
  }

  try {
    const response = props.cashRegister
      ? await updateCashRegister.mutateAsync({ id: props.cashRegister.id, payload: shared, form })
      : await createCashRegister.mutateAsync({ payload: shared, form })
    emit('saved', response.result)
  } catch {
    // Field errors are on the form; other errors surface via the toast handler.
  }
}
</script>

<template>
  <Form :form="form" @submit="onSubmit">
    <FormTextField v-model="form.payload.name" name="name" label="Назва" placeholder="Назва каси" :auto-focus="!isEdit" />

    <div class="flex flex-col gap-4 rounded-lg border border-slate-200 p-4">
      <div>
        <span class="text-sm font-medium text-slate-700">Checkbox</span>
        <p v-if="isEdit" class="mt-0.5 text-xs text-slate-400">Залиште порожнім, щоб не змінювати збережені дані.</p>
      </div>

      <FormTextField v-model="form.payload.checkbox_login" name="checkbox_login" label="Логін" placeholder="Логін Checkbox" />

      <FormTextField
        v-model="form.payload.checkbox_password"
        name="checkbox_password"
        label="Пароль"
        type="password"
        autocomplete="new-password"
      />

      <FormTextField
        v-model="form.payload.checkbox_license_key"
        name="checkbox_license_key"
        label="Ліцензійний ключ"
        placeholder="License key"
      />
    </div>

    <div class="flex flex-col gap-1.5">
      <Checkbox v-model="isProduction">Продакшн-режим</Checkbox>
      <p class="text-xs text-slate-400">Увімкнено — робота через продакшн API Checkbox; вимкнено — тестовий (dev) API.</p>
    </div>

    <div class="flex flex-col gap-1.5">
      <Checkbox v-model="enableCash">Готівка</Checkbox>
      <p class="text-xs text-slate-400">Депозит готівки при відкритті зміни.</p>
    </div>

    <Checkbox v-model="enableEmailNotification">Email-сповіщення</Checkbox>
    <Checkbox v-model="enableSmsNotification">SMS-сповіщення</Checkbox>

    <div class="flex flex-col gap-4 rounded-lg border border-slate-200 p-4">
      <div>
        <span class="text-sm font-medium text-slate-700">Privat24</span>
        <p v-if="isEdit" class="mt-0.5 text-xs text-slate-400">Залиште порожнім, щоб не змінювати збережені дані.</p>
      </div>

      <FormTextField
        v-model="form.payload.privat24_token"
        name="privat24_token"
        label="Токен"
        type="password"
        autocomplete="new-password"
      />

      <FormTextField v-model="form.payload.privat24_proxy" name="privat24_proxy" label="Проксі" placeholder="http://proxy:port" />
    </div>

    <div class="flex flex-col gap-1.5">
      <Select
        v-model="form.payload.shop_id"
        name="shop_id"
        label="Магазин"
        :options="shopOptions"
        placeholder="Без прив'язки"
        clearable
        clear-label="Без прив'язки"
      />
      <p class="text-xs text-slate-400">Довідкова прив'язка каси до магазину.</p>
    </div>

    <Checkbox v-if="isEdit" v-model="isActive">Активна</Checkbox>

    <template #footer>
      <div class="flex justify-end">
        <PrimaryButton type="submit" :loading="isPending">
          {{ isEdit ? 'Зберегти зміни' : 'Створити касу' }}
        </PrimaryButton>
      </div>
    </template>
  </Form>
</template>
