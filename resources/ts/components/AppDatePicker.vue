useNepaliDate
<script setup lang="ts">
import { useTheme } from 'vuetify'
import FlatPickr from 'vue-flatpickr-component'
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect'
import 'flatpickr/dist/plugins/monthSelect/style.css'
import { BS_DAY_ITEMS, BS_MONTHS, BS_MONTH_ITEMS, adToBs, bsToAd, calendarMode } from '@/composable/useNepaliDate'
import { nextTick } from 'vue'

const props = withDefaults(defineProps<Props>(), {
  modelValue: '',
  label: '',
  disabled: false,
  readonly: false,
  clearable: false,
  errorMessages: () => [],
  config: () => ({}),
  monthOnly: false,
  allowBs: true,
})

const emit = defineEmits<{
    'update:modelValue': [value: string]
    'blur': []
}>()

defineOptions({
  inheritAttrs: false,
})

interface Props {
    modelValue?: string
    label?: string
    placeholder?: string
    disabled?: boolean
    readonly?: boolean
    clearable?: boolean
    errorMessages?: string[]
    config?: Record<string, any>
    monthOnly?: boolean
    allowBs?: boolean

}

const vuetifyTheme = useTheme()

const refFlatPicker = ref()
const isCalendarOpen = ref(false)

const flatpickrConfig = computed(() => {
  const fallbackMax = new Date()

  fallbackMax.setFullYear(fallbackMax.getFullYear() + 20)

  const base = {
    dateFormat: 'Y-m-d',
    altInput: true,
    altFormat: 'F j, Y',
    appendTo: document.body,

    // flatpickr builds its own visible input; give it the field's accessible name.
    onReady: (_dates: Date[], _str: string, instance: { altInput?: HTMLInputElement }) => {
      instance.altInput?.setAttribute('aria-label', props.label || 'Date')
    },

    // On touch devices flatpickr otherwise swaps in a native date input and
    // never builds its calendar; that input is hidden here, so nothing opens.
    disableMobile: true,
    maxDate: fallbackMax.toISOString().split('T')[0],
    ...props.config,
  }

  if (props.monthOnly) {
    return {
      ...base,
      plugins: [
        monthSelectPlugin({
          shorthand: false,
          dateFormat: 'Y-m',
          altFormat: 'F Y',
        }),
      ],
    }
  }

  return base
})

/**
 * The calendar is appended to <body>, which sits outside the VApp element where
 * Vuetify declares --v-theme-*. Without a v-theme--* class of its own every
 * token in the calendar's styles resolves to nothing, so it rendered untheme d
 * in both modes. Stamping the class is not enough on its own either: it has to
 * be re-applied when the calendar is (re)created and when the theme flips, and
 * the previous theme's class has to come off.
 */
const updateThemeClassInCalendar = () => {
  const container = refFlatPicker.value?.fp?.calendarContainer
  if (!container) return

  container.classList.remove('v-theme--light', 'v-theme--dark')
  container.classList.add(`v-theme--${vuetifyTheme.global.name.value}`)
}

onMounted(() => {
  updateThemeClassInCalendar()
})

// Re-stamp on every theme change — the calendar outlives a light/dark flip.
watch(() => vuetifyTheme.global.name.value, () => {
  updateThemeClassInCalendar()
})

const handleInput = (val: string) => {
  emit('update:modelValue', val)
  nextTick(() => {
    emit('blur')
  })
}

const handleBlur = () => {
  if (isCalendarOpen.value) return
  emit('blur')
}

const handleClose = () => {
  isCalendarOpen.value = false
  nextTick(() => {
    emit('blur')
  })
}

const handleClear = () => {
  bs.year = bs.month = bs.day = null
  bsError.value = ''
  emit('update:modelValue', '')
  nextTick(() => {
    emit('blur')
  })
}

const openCalendar = () => {
  if (isBs.value) return // BS mode uses the menu instead of flatpickr
  if (!props.disabled && refFlatPicker.value) {
    refFlatPicker.value.fp.open()
  }
}

// ─── BS / AD mode ─────────────────────────────────────────────────────────────
const isBs = computed(() => props.allowBs && calendarMode.value === 'BS')
const bsMenuOpen = ref(false)
const bsError = ref('')

const bs = reactive<{ year: number | null; month: number | null; day: number | null }>({
  year: null,
  month: null,
  day: null,
})

// Keep the BS inputs in sync with the AD model value (initial load, external changes, clear).
watch(
  () => [props.modelValue, isBs.value, props.monthOnly],
  () => {
    if (!isBs.value) return
    bsError.value = ''

    if (!props.modelValue) {
      bs.year = bs.month = bs.day = null

      return
    }

    try {
      Object.assign(bs, adToBs(props.modelValue, props.monthOnly))
    } catch {
      bs.year = bs.month = bs.day = null
    }
  },
  { immediate: true },
)

const bsDisplayValue = computed(() => {
  if (bs.year == null || bs.month == null) return ''
  if (props.monthOnly) return `${BS_MONTHS[bs.month]} ${bs.year}`

  return bs.day ? `${bs.day} ${BS_MONTHS[bs.month]} ${bs.year}` : ''
})

const fieldValue = computed(() => (isBs.value ? bsDisplayValue.value : props.modelValue))

const fieldMessages = computed(() =>
  isBs.value && props.modelValue ? [`AD: ${props.modelValue}`] : [],
)

const fieldErrors = computed(() =>
  bsError.value ? [...props.errorMessages, bsError.value] : props.errorMessages,
)

// Convert BS -> AD and emit as soon as all needed parts are filled in.
const onBsChange = () => {
  bsError.value = ''

  if (!bs.year || bs.month == null) return
  if (!props.monthOnly && !bs.day) return

  try {
    const ad = bsToAd(Number(bs.year), bs.month, bs.day ?? 1, props.monthOnly)

    // Catch days that don't exist in that BS month (e.g. 32 in a 30-day month).
    if (!props.monthOnly && adToBs(ad, false).month !== bs.month) {
      throw new Error('day overflow')
    }

    emit('update:modelValue', ad)
    nextTick(() => emit('blur'))
  } catch {
    bsError.value = 'Invalid Nepali date. Please check the year, month and day.'
  }
}

const onModeChange = () => {
  bsMenuOpen.value = false
  bsError.value = ''
}
</script>

<template>
  <div class="app-date-picker-wrapper">
    <VMenu
      v-model="bsMenuOpen"
      :close-on-content-click="false"
      :disabled="!isBs || disabled"
      location="bottom start"
    >
      <template #activator="{ props: menuProps }">
        <VTextField
          v-bind="menuProps"
          role="combobox"
          :aria-expanded="bsMenuOpen ? 'true' : 'false'"
          :model-value="fieldValue"
          :label="label"
          :placeholder="placeholder"
          :disabled="disabled"
          readonly
          variant="outlined"
          :clearable="clearable"
          :error-messages="fieldErrors"
          :messages="fieldMessages"
          prepend-inner-icon="ri-calendar-line"
          density="comfortable"
          @click="openCalendar"
          @click:clear="handleClear"
          @blur="handleBlur"
        >
          <template #label>
            <slot name="label">
              {{ label }}
            </slot>
          </template>

          <template
            v-if="allowBs"
            #append-inner
          >
            <VBtnToggle
              v-model="calendarMode"
              mandatory
              divided
              density="compact"
              variant="outlined"
              color="primary"
              class="calendar-mode-toggle"
              @click.stop
              @update:model-value="onModeChange"
            >
              <VBtn
                value="AD"
                size="x-small"
              >
                AD
              </VBtn>
              <VBtn
                value="BS"
                size="x-small"
              >
                BS
              </VBtn>
            </VBtnToggle>
          </template>
        </VTextField>
      </template>

      <!-- BS picker (only opens in BS mode) -->
      <VCard
        min-width="300"
        class="pa-4"
      >
        <div class="text-subtitle-2 mb-3">
          Select date in Nepali calendar (BS)
        </div>

        <VRow dense>
          <VCol :cols="monthOnly ? 5 : 4">
            <VTextField
              v-model.number="bs.year"
              type="number"
              min="1970"
              max="2100"
              label="Year"
              placeholder="2075"
              variant="outlined"
              density="comfortable"
              hide-details
              @update:model-value="onBsChange"
            />
          </VCol>
          <VCol :cols="monthOnly ? 7 : 5">
            <VSelect
              v-model="bs.month"
              :items="BS_MONTH_ITEMS"
              label="Month"
              variant="outlined"
              density="comfortable"
              hide-details
              @update:model-value="onBsChange"
            />
          </VCol>
          <VCol
            v-if="!monthOnly"
            cols="3"
          >
            <VSelect
              v-model="bs.day"
              :items="BS_DAY_ITEMS"
              label="Day"
              variant="outlined"
              density="comfortable"
              hide-details
              @update:model-value="onBsChange"
            />
          </VCol>
        </VRow>

        <div class="d-flex align-center justify-space-between mt-3">
          <span
            class="text-caption"
            :class="bsError ? 'text-error' : 'text-medium-emphasis'"
          >
            {{ bsError || `AD: ${modelValue || '—'}` }}
          </span>
          <VBtn
            size="small"
            variant="text"
            color="primary"
            @click="bsMenuOpen = false"
          >
            Done
          </VBtn>
        </div>
      </VCard>
    </VMenu>

    <FlatPickr
      ref="refFlatPicker"
      :model-value="modelValue"
      :config="flatpickrConfig"
      :placeholder="placeholder"
      :disabled="disabled"
      class="flat-picker-hidden"
      :aria-label="label"
      @update:model-value="handleInput"
      @on-open="isCalendarOpen = true; updateThemeClassInCalendar()"
      @on-close="handleClose"
    />
  </div>
</template>

<style lang="scss">
@use "flatpickr/dist/flatpickr.css";

.app-date-picker-wrapper {
    position: relative;
}

.flat-picker-hidden {
    position: absolute;
    opacity: 0;
    pointer-events: none;
    width: 0;
    height: 0;
}

.flatpickr-calendar {
    border-radius: 8px;
    background-color: rgb(var(--v-theme-surface));
    box-shadow: 0px 8px 24px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(var(--v-border-color), 0.12);
    padding: 8px;
    width: 320px;
    max-width: calc(100vw - 16px);

    .flatpickr-months {
        padding: 8px 0 12px;

        .flatpickr-month {
            height: 36px;
        }

        .flatpickr-current-month {
            font-size: 1rem;
            font-weight: 600;
            color: rgba(var(--v-theme-on-surface), 0.87);

            .flatpickr-monthDropdown-months {
                font-weight: 600;
                appearance: none;
                background: transparent;
                border: none;
                color: rgba(var(--v-theme-on-surface), 0.87);
            }

            .numInputWrapper {
                input.cur-year {
                    font-weight: 600;
                    color: rgba(var(--v-theme-on-surface), 0.87);
                }
            }
        }
        .calendar-mode-toggle {
    height: 28px;

    .v-btn {
        min-width: 36px;
        font-weight: 600;
    }
}

        .flatpickr-prev-month,
        .flatpickr-next-month {
            fill: rgba(var(--v-theme-on-surface), 0.6);
            padding: 8px;
            border-radius: 4px;
            transition: all 0.2s;

            &:hover {
                background: rgba(var(--v-theme-on-surface), 0.08);

                svg {
                    fill: rgba(var(--v-theme-on-surface), 0.87);
                }
            }

            svg {
                width: 14px;
                height: 14px;
                fill: rgba(var(--v-theme-on-surface), 0.6);
                stroke: none;
            }
        }
    }

    .flatpickr-weekdays {
        margin: 8px 0;

        .flatpickr-weekday {
            color: rgba(var(--v-theme-on-surface), 0.6);
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
    }

    .flatpickr-days {
        width: 100%;

        .dayContainer {
            width: 100%;
            min-width: 100%;
            max-width: 100%;
        }
    }

    .flatpickr-day {
        color: rgba(var(--v-theme-on-background), 0.87);
        border-radius: 6px;
        font-weight: 500;
        height: 40px;
        line-height: 40px;
        max-width: 40px;
        transition: all 0.2s ease;
        border: none;

        &.today {
            border: 2px solid rgb(var(--v-theme-primary));
            background-color: transparent;
            color: rgb(var(--v-theme-primary));
            font-weight: 600;

            &:hover {
                background-color: rgba(var(--v-theme-primary), 0.08);
            }
        }

        &.selected,
        &.selected:hover {
            background: rgb(var(--v-theme-primary));
            color: rgb(var(--v-theme-on-primary));
            font-weight: 600;
            box-shadow: 0px 2px 4px rgba(var(--v-theme-primary), 0.3);
            border: none;
        }

        &.inRange {
            background: rgba(var(--v-theme-primary), 0.12) !important;
            color: rgb(var(--v-theme-primary));
            box-shadow: none !important;
            border: none;
        }

        &.startRange,
        &.endRange {
            background: rgb(var(--v-theme-primary)) !important;
            color: rgb(var(--v-theme-on-primary));
            font-weight: 600;
            box-shadow: 0px 2px 4px rgba(var(--v-theme-primary), 0.3);
        }

        &.prevMonthDay,
        &.nextMonthDay {
            color: rgba(var(--v-theme-on-background), 0.38);
        }

        &.flatpickr-disabled {
            color: rgba(var(--v-theme-on-background), 0.26);
            cursor: not-allowed;
        }

        &:hover:not(.selected):not(.startRange):not(.endRange):not(.flatpickr-disabled) {
            background: rgba(var(--v-theme-on-surface), 0.08);
            color: rgba(var(--v-theme-on-surface), 0.87);
            border: none;
        }
    }

    &.open {
        z-index: 20100 !important;
    }

    &::before,
    &::after {
        display: none;
    }

    // Time picker styles (if enabled)
    &.hasTime {
        .flatpickr-time {
            border-top: 1px solid rgba(var(--v-border-color), 0.12);
            margin-top: 8px;
            padding-top: 12px;

            input,
            .flatpickr-am-pm {
                color: rgba(var(--v-theme-on-surface), 0.87);
                font-weight: 500;

                &:hover,
                &:focus {
                    background: rgba(var(--v-theme-on-surface), 0.04);
                }
            }

            .flatpickr-time-separator {
                color: rgba(var(--v-theme-on-surface), 0.6);
            }
        }
    }

    // Month select plugin styles
    .flatpickr-monthSelect-months {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        padding: 4px 0 8px;

        .flatpickr-monthSelect-month {
            flex: 1 0 calc(33.333% - 4px);
            text-align: center;
            padding: 10px 4px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            color: rgba(var(--v-theme-on-surface), 0.87);
            transition: all 0.2s ease;
            border: none;

            &:hover:not(.selected):not(.flatpickr-disabled) {
                background: rgba(var(--v-theme-on-surface), 0.08);
                color: rgba(var(--v-theme-on-surface), 0.87);
            }

            &.selected {
                background: rgb(var(--v-theme-primary));
                color: #ffffff !important;
                font-weight: 600;
                box-shadow: 0px 2px 4px rgba(var(--v-theme-primary), 0.3);
            }

            &.today {
                border: 2px solid rgb(var(--v-theme-primary));
                color: rgb(var(--v-theme-primary));
                font-weight: 600;

                &:hover:not(.selected) {
                    background: rgba(var(--v-theme-primary), 0.08);
                }
            }

            &.flatpickr-disabled {
                color: rgba(var(--v-theme-on-background), 0.26);
                cursor: not-allowed;
            }
        }
    }
}
</style>
