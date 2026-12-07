<script lang="ts" setup>
import { type DateValue, parseDate } from '@internationalized/date'
import { CalendarIcon, ChevronLeftIcon, ChevronRightIcon, XIcon } from 'lucide-vue-next'
import {
  DatePickerCalendar,
  DatePickerCell,
  DatePickerCellTrigger,
  DatePickerContent,
  DatePickerField,
  DatePickerGrid,
  DatePickerGridBody,
  DatePickerGridHead,
  DatePickerGridRow,
  DatePickerHeadCell,
  DatePickerHeader,
  DatePickerHeading,
  DatePickerInput,
  DatePickerNext,
  DatePickerPrev,
  DatePickerRoot,
  DatePickerTrigger
} from 'reka-ui'
import { computed } from 'vue'

import { cn } from '@/07-shared/utils'

import { FormField, delegateFormFieldProps } from '../form-field'
import type { DatePickerProps } from './interface'

// Date field on reka-ui DatePicker (segmented input + calendar popover).
// The model carries an ISO `YYYY-MM-DD` string or null.
const props = withDefaults(defineProps<DatePickerProps>(), {
  clearable: true
})

const formFieldProps = delegateFormFieldProps(props)
const model = defineModel<string | null>({ default: null })

const parsed = computed<DateValue | undefined>(() => {
  if (!model.value) return undefined
  try {
    return parseDate(model.value.slice(0, 10))
  } catch {
    return undefined
  }
})

function onUpdate(value: DateValue | undefined) {
  model.value = value ? value.toString() : null
}
</script>

<template>
  <FormField v-bind="formFieldProps" :class="props.class">
    <template #default="{ id: slotId, firstError, disabled, loading }">
      <DatePickerRoot
        :model-value="parsed"
        locale="uk"
        :disabled="disabled || loading"
        @update:model-value="onUpdate"
      >
        <DatePickerField
          v-slot="{ segments }"
          :id="props.id ?? slotId"
          :aria-invalid="Boolean(firstError)"
          :class="
            cn(
              'flex h-11 w-full items-center gap-2 rounded-lg border bg-white px-3.5 text-sm text-slate-900 transition-colors select-none focus-within:ring-2 data-[disabled]:cursor-not-allowed data-[disabled]:opacity-60',
              firstError
                ? 'border-rose-400 focus-within:border-rose-500 focus-within:ring-rose-500/30'
                : 'border-slate-300 focus-within:border-indigo-500 focus-within:ring-indigo-500/30'
            )
          "
        >
          <div class="flex flex-1 items-center">
            <template v-for="segment in segments" :key="segment.part">
              <DatePickerInput
                :part="segment.part"
                :class="
                  segment.part === 'literal'
                    ? 'text-slate-400'
                    : 'rounded px-0.5 tabular-nums focus:bg-indigo-50 focus:text-indigo-700 focus:outline-none data-[placeholder]:text-slate-400'
                "
              >
                {{ segment.value }}
              </DatePickerInput>
            </template>
          </div>

          <button
            v-if="props.clearable && model"
            type="button"
            aria-label="Очистити дату"
            class="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
            @click.stop="model = null"
          >
            <XIcon :size="14" />
          </button>

          <DatePickerTrigger
            aria-label="Відкрити календар"
            class="flex size-6 shrink-0 cursor-pointer items-center justify-center rounded-md text-slate-400 transition-colors hover:bg-indigo-50 hover:text-indigo-600 focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:outline-none"
          >
            <CalendarIcon :size="15" />
          </DatePickerTrigger>
        </DatePickerField>

        <DatePickerContent
          :side-offset="6"
          class="z-50 rounded-xl border border-slate-200 bg-white p-3 shadow-xl shadow-slate-900/10"
        >
          <DatePickerCalendar v-slot="{ weekDays, grid }" class="select-none">
            <DatePickerHeader class="mb-2 flex items-center justify-between gap-2">
              <DatePickerPrev
                class="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
              >
                <ChevronLeftIcon :size="16" />
              </DatePickerPrev>
              <DatePickerHeading class="text-sm font-semibold text-slate-900 capitalize" />
              <DatePickerNext
                class="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
              >
                <ChevronRightIcon :size="16" />
              </DatePickerNext>
            </DatePickerHeader>

            <DatePickerGrid v-for="month in grid" :key="month.value.toString()" class="w-full border-collapse">
              <DatePickerGridHead>
                <DatePickerGridRow class="grid grid-cols-7">
                  <DatePickerHeadCell
                    v-for="day in weekDays"
                    :key="day"
                    class="pb-1 text-center text-xs font-medium text-slate-400"
                  >
                    {{ day }}
                  </DatePickerHeadCell>
                </DatePickerGridRow>
              </DatePickerGridHead>
              <DatePickerGridBody>
                <DatePickerGridRow v-for="(weekDates, index) in month.rows" :key="`week-${index}`" class="grid grid-cols-7">
                  <DatePickerCell v-for="weekDate in weekDates" :key="weekDate.toString()" :date="weekDate">
                    <DatePickerCellTrigger
                      :day="weekDate"
                      :month="month.value"
                      class="flex size-8 cursor-pointer items-center justify-center rounded-lg text-sm text-slate-700 transition-colors hover:bg-indigo-50 hover:text-indigo-700 focus-visible:ring-2 focus-visible:ring-indigo-500/40 focus-visible:outline-none data-[outside-view]:text-slate-300 data-[selected]:bg-indigo-600 data-[selected]:font-medium data-[selected]:text-white data-[today]:font-semibold data-[selected]:hover:bg-indigo-600"
                    />
                  </DatePickerCell>
                </DatePickerGridRow>
              </DatePickerGridBody>
            </DatePickerGrid>
          </DatePickerCalendar>
        </DatePickerContent>
      </DatePickerRoot>
    </template>
  </FormField>
</template>
