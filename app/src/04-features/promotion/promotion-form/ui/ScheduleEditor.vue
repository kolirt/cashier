<script lang="ts" setup>
import { Trash2Icon } from 'lucide-vue-next'
import { reactive, ref } from 'vue'

import type { PromotionSchedule } from '@/06-entities/promotion'

import { Checkbox, TimeField } from '@/07-shared/ui'

// ISO weekday order: 1 = Monday … 7 = Sunday.
const DAYS: Array<{ key: string; label: string }> = [
  { key: '1', label: 'Понеділок' },
  { key: '2', label: 'Вівторок' },
  { key: '3', label: 'Середа' },
  { key: '4', label: 'Четвер' },
  { key: '5', label: "П'ятниця" },
  { key: '6', label: 'Субота' },
  { key: '7', label: 'Неділя' }
]

const model = defineModel<PromotionSchedule | null>({ default: null })

function cloneSchedule(source: PromotionSchedule | null): PromotionSchedule {
  const out: PromotionSchedule = {}
  if (source) {
    for (const key of Object.keys(source)) {
      out[key] = (source[key] ?? []).map((window) => ({ from: window.from, to: window.to }))
    }
  }
  return out
}

// Disabled = the promotion is active around the clock (schedule === null).
const scheduled = ref(model.value !== null)
const days = reactive<PromotionSchedule>(cloneSchedule(model.value))

function sync() {
  if (!scheduled.value) {
    model.value = null
    return
  }
  const out: PromotionSchedule = {}
  for (const key of Object.keys(days)) out[key] = (days[key] ?? []).map((window) => ({ from: window.from, to: window.to }))
  model.value = out
}

function onToggleScheduled(next: boolean) {
  scheduled.value = next
  sync()
}

function isDayOn(key: string): boolean {
  return Array.isArray(days[key])
}

function onToggleDay(key: string, next: boolean) {
  if (next) days[key] = [{ from: '10:00', to: '22:00' }]
  else delete days[key]
  sync()
}

function intervalsOf(key: string): Array<{ from: string; to: string }> {
  return days[key] ?? []
}

function addInterval(key: string) {
  if (!days[key]) days[key] = []
  intervalsOf(key).push({ from: '10:00', to: '22:00' })
  sync()
}

function removeInterval(key: string, index: number) {
  intervalsOf(key).splice(index, 1)
  sync()
}

// TimeField emits null while segments are being cleared — keep the last value.
function setBound(window: { from: string; to: string }, bound: 'from' | 'to', value: string | null) {
  if (value === null) return
  window[bound] = value
  sync()
}
</script>

<template>
  <div class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-4">
    <Checkbox :model-value="scheduled" @update:model-value="onToggleScheduled">Працює за розкладом</Checkbox>

    <p v-if="!scheduled" class="text-sm text-slate-400">Акція діє завжди — без обмежень за днями та годинами.</p>

    <div v-else class="flex flex-col gap-2">
      <div v-for="day in DAYS" :key="day.key" class="rounded-lg border border-slate-200 bg-white p-3">
        <div class="flex items-center justify-between gap-3">
          <Checkbox :model-value="isDayOn(day.key)" @update:model-value="(next) => onToggleDay(day.key, next)">
            {{ day.label }}
          </Checkbox>

          <button
            v-if="isDayOn(day.key)"
            type="button"
            class="text-xs font-medium text-indigo-600 hover:text-indigo-700"
            @click="addInterval(day.key)"
          >
            + Додати інтервал
          </button>
        </div>

        <div v-if="isDayOn(day.key)" class="mt-3 flex flex-col gap-2">
          <p v-if="intervalsOf(day.key).length === 0" class="text-xs text-slate-400">
            Немає інтервалів — додайте хоча б один.
          </p>

          <div v-for="(window, index) in intervalsOf(day.key)" :key="index" class="flex items-center gap-2">
            <TimeField
              :model-value="window.from"
              class="w-fit"
              @update:model-value="(value) => setBound(window, 'from', value)"
            />
            <span class="text-slate-400">–</span>
            <TimeField
              :model-value="window.to"
              class="w-fit"
              @update:model-value="(value) => setBound(window, 'to', value)"
            />
            <button
              type="button"
              class="flex size-9 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
              aria-label="Видалити інтервал"
              @click="removeInterval(day.key, index)"
            >
              <Trash2Icon :size="16" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
