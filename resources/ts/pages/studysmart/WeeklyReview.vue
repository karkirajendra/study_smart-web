<script setup lang="ts">
interface Day { date: string; planned: number; done: number }
interface Review {
  from: string; to: string; planned_minutes: number; done_minutes: number; accuracy_percent: number | null
  completed: number; skipped: number; deferred: number; pending: number; days: Day[]
  by_type: Record<string, { planned: number; done: number }>; advice: string
}
const props = defineProps<{ review: Review }>()
const max = Math.max(1, ...props.review.days.map(d => Math.max(d.planned, d.done)))
const typeLabel: Record<string, string> = { learning: 'Study sessions', task: 'Tasks', review: 'Flashcard review' }
</script>

<template>
  <div>
    <h1 class="text-h5 mb-1">Last week: plan against reality</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">{{ review.from }} to {{ review.to }}. Figures are shown as they happened; nothing is adjusted.</p>

    <v-row>
      <v-col v-for="stat in [
        { label: 'Planned', value: `${review.planned_minutes} min` },
        { label: 'Done', value: `${review.done_minutes} min` },
        { label: 'Plan accuracy', value: review.accuracy_percent === null ? '—' : `${review.accuracy_percent}%` },
        { label: 'Skipped / carried over', value: `${review.skipped} / ${review.deferred}` },
      ]" :key="stat.label" cols="6" md="3">
        <v-card rounded="lg" variant="outlined" class="pa-4">
          <div class="text-caption text-medium-emphasis">{{ stat.label }}</div>
          <div class="text-h5">{{ stat.value }}</div>
        </v-card>
      </v-col>
    </v-row>

    <v-alert type="info" variant="tonal" class="my-4">{{ review.advice }}</v-alert>

    <v-row>
      <v-col cols="12" md="8">
        <v-card rounded="lg" variant="outlined" class="pa-4">
          <v-card-title class="px-0">Each day</v-card-title>
          <div v-for="d in review.days" :key="d.date" class="d-flex align-center mb-3 ga-3">
            <div class="text-body-2" style="width: 96px">{{ new Date(d.date + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }) }}</div>
            <div class="flex-grow-1">
              <v-progress-linear :model-value="(d.planned / max) * 100" height="8" rounded color="grey-lighten-1" class="mb-1" aria-label="Planned minutes" />
              <v-progress-linear :model-value="(d.done / max) * 100" height="8" rounded color="success" aria-label="Completed minutes" />
            </div>
            <div class="text-caption text-no-wrap" style="width: 110px; text-align: right">{{ d.done }} / {{ d.planned }} min</div>
          </div>
          <div class="text-caption text-medium-emphasis">Grey: planned. Green: done.</div>
        </v-card>
      </v-col>
      <v-col cols="12" md="4">
        <v-card rounded="lg" variant="outlined" class="pa-4">
          <v-card-title class="px-0">By kind of work</v-card-title>
          <div v-for="(t, key) in review.by_type" :key="key" class="mb-3">
            <div class="text-body-2">{{ typeLabel[key] ?? key }}</div>
            <div class="text-caption text-medium-emphasis">{{ t.done }} of {{ t.planned }} min done</div>
          </div>
          <v-alert v-if="Object.keys(review.by_type).length === 0" type="info" variant="tonal">No plan items this week.</v-alert>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>
