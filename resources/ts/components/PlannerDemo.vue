<script setup lang="ts">
import { computed, reactive, ref } from 'vue'

/**
 * Interactive planner demo for the home page. Drag the hours, and the plan re-fits; tick a task to see progress.
 * It runs entirely in the browser with example tasks. It does not use or save anyone's data.
 */
interface DemoTask { id: number; title: string; minutes: number; due: number; color: string; done: boolean }

const hours = ref(3)
const tasks = reactive<DemoTask[]>([
  { id: 1, title: 'Arrays: practice set', minutes: 45, due: 4, color: '37, 99, 235', done: false },
  { id: 2, title: 'Flashcards: 12 due', minutes: 24, due: 9, color: '217, 119, 6', done: false },
  { id: 3, title: 'Assignment 2 draft', minutes: 60, due: 2, color: '220, 38, 38', done: false },
  { id: 4, title: 'Linked lists quiz', minutes: 30, due: 6, color: '15, 118, 110', done: false },
  { id: 5, title: 'Read: sorting chapter', minutes: 40, due: 12, color: '124, 58, 237', done: false },
])

/** Earliest deadline first, then fit as many as the hours allow. Tasks that do not fit are shown as moved. */
const plan = computed(() => {
  const budget = hours.value * 60
  const ordered = [...tasks].sort((a, b) => a.due - b.due)
  let used = 0
  const scheduled: DemoTask[] = []
  const moved: DemoTask[] = []
  for (const t of ordered) {
    if (used + t.minutes <= budget) { scheduled.push(t); used += t.minutes } else moved.push(t)
  }

  return { scheduled, moved, used, budget }
})

const doneMinutes = computed(() => plan.value.scheduled.filter(t => t.done).reduce((s, t) => s + t.minutes, 0))
const percent = computed(() => (plan.value.used ? Math.round((doneMinutes.value / plan.value.used) * 100) : 0))
const message = computed(() => {
  if (plan.value.moved.length === 0) return 'Everything fits. Tick items off as you go.'

  return `${plan.value.moved.length} task${plan.value.moved.length === 1 ? '' : 's'} moved to another day to protect the nearest deadline.`
})
</script>

<template>
  <div class="planner">
    <div class="planner-head d-flex flex-wrap align-center ga-4 mb-6">
      <div class="flex-grow-1" style="min-width: 220px">
        <div class="text-caption font-weight-bold text-uppercase text-primary mb-1">Try it</div>
        <div class="text-h5 font-weight-bold">How many hours do you have today?</div>
        <div class="text-body-2 text-medium-emphasis">Drag the slider. The plan re-fits, and tells you what moved.</div>
      </div>
      <div class="hours-badge text-center">
        <div class="hours-value">{{ hours }}<span class="hours-unit">h</span></div>
        <div class="text-caption text-medium-emphasis">available</div>
      </div>
    </div>

    <v-slider
      v-model="hours"
      :min="1"
      :max="8"
      :step="1"
      color="primary"
      track-color="rgb(var(--v-theme-on-surface), 0.12)"
      thumb-label="always"
      show-ticks="always"
      tick-size="4"
      class="mb-8 px-2"
      aria-label="Hours available today"
    />

    <div class="planner-grid">
      <div class="plan-col">
        <div class="d-flex align-center mb-3">
          <div class="text-subtitle-1 font-weight-bold">Today's plan</div>
          <v-spacer />
          <v-chip size="small" variant="tonal" color="primary">{{ plan.used }} of {{ plan.budget }} min</v-chip>
        </div>
        <TransitionGroup name="plan" tag="div" class="d-flex flex-column ga-2">
          <div
            v-for="t in plan.scheduled"
            :key="t.id"
            class="task-card d-flex align-center ga-3 pa-3 rounded-xl"
            :class="{ 'task-done': t.done }"
            :style="{ '--c': t.color }"
            role="button"
            tabindex="0"
            :aria-pressed="t.done"
            @click="t.done = !t.done"
            @keydown.enter.prevent="t.done = !t.done"
            @keydown.space.prevent="t.done = !t.done"
          >
            <span class="task-dot" />
            <div class="flex-grow-1" style="min-width: 0">
              <div class="font-weight-semibold text-body-2 task-title">{{ t.title }}</div>
              <div class="text-caption text-medium-emphasis">{{ t.minutes }} min · due in {{ t.due }} day{{ t.due === 1 ? '' : 's' }}</div>
            </div>
            <v-icon :icon="t.done ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line'" :color="t.done ? 'success' : 'medium-emphasis'" />
          </div>
        </TransitionGroup>
        <div v-if="plan.moved.length" class="moved mt-4 pa-3 rounded-lg text-body-2">
          <v-icon icon="ri-information-line" size="18" class="mr-1" />{{ message }}
          <div class="mt-2 d-flex flex-wrap ga-2">
            <v-chip v-for="t in plan.moved" :key="t.id" size="small" variant="outlined">{{ t.title }}</v-chip>
          </div>
        </div>
        <div v-else class="moved ok mt-4 pa-3 rounded-lg text-body-2">
          <v-icon icon="ri-sparkling-line" size="18" class="mr-1" />{{ message }}
        </div>
      </div>

      <div class="progress-col text-center">
        <div class="pl-ring-wrap mx-auto">
          <svg viewBox="0 0 120 120" class="pl-ring" aria-hidden="true">
            <circle cx="60" cy="60" r="52" class="pl-track" />
            <circle cx="60" cy="60" r="52" class="pl-fill" :style="{ strokeDashoffset: 327 - (327 * percent) / 100 }" />
          </svg>
          <div class="pl-label">
            <div class="pl-value">{{ percent }}%</div>
            <div class="text-caption text-medium-emphasis">done</div>
          </div>
        </div>
        <div class="text-body-2 text-medium-emphasis mt-4">Tick a task and the ring moves.</div>
      </div>
    </div>

    <div class="text-caption text-medium-emphasis text-center mt-8">Example tasks for this demo only. Your own plan is built from your real deadlines.</div>
  </div>
</template>

<style scoped>
.planner {
  padding: 36px;
  border-radius: 28px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgb(var(--v-theme-on-surface), 0.07);
  box-shadow: 0 24px 60px rgb(15 23 42 / 8%);
}
.hours-badge {
  min-width: 120px;
  padding: 14px 20px;
  border-radius: 20px;
  background: linear-gradient(135deg, rgb(var(--v-theme-primary), 0.14), rgb(var(--v-theme-primary), 0.04));
}
.hours-value {
  font-family: var(--ss-font-display);
  font-size: 2.4rem;
  font-weight: 700;
  line-height: 1;
  color: rgb(var(--v-theme-primary));
}
.hours-unit {
  font-size: 1.1rem;
  margin-left: 2px;
}
.planner-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr);
  gap: 32px;
  align-items: center;
}
.task-card {
  cursor: pointer;
  position: relative;
  background: rgb(var(--c), 0.07);
  border: 1px solid rgb(var(--c), 0.18);
  transition: transform 0.18s ease, box-shadow 0.18s ease, opacity 0.18s ease;
  user-select: none;
}
.task-card:hover,
.task-card:focus-visible {
  transform: translateX(4px);
  box-shadow: 0 10px 24px rgb(var(--c), 0.18);
  outline: none;
}
.task-done {
  opacity: 0.6;
}
.task-done .task-title {
  text-decoration: line-through;
}
.task-dot {
  width: 10px;
  height: 36px;
  border-radius: 6px;
  background: rgb(var(--c));
  flex-shrink: 0;
}
.moved {
  background: rgb(var(--v-theme-warning), 0.1);
  color: rgb(var(--v-theme-on-surface));
}
.moved.ok {
  background: rgb(var(--v-theme-success), 0.1);
}
.pl-ring-wrap {
  position: relative;
  width: 200px;
  height: 200px;
  border: 0;
  outline: none;
}
.pl-ring {
  display: block;
  width: 100%;
  height: 100%;
  overflow: visible;
  border: 0;
  outline: none;
  transform: rotate(-90deg);
}
.pl-track {
  fill: none;
  stroke: rgb(var(--v-theme-on-surface), 0.08);
  stroke-width: 12;
}
.pl-fill {
  fill: none;
  stroke: rgb(var(--v-theme-primary));
  stroke-width: 12;
  stroke-linecap: round;
  stroke-dasharray: 327;
  transition: stroke-dashoffset 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}
.pl-label {
  position: absolute;
  inset: 0;
  display: grid;
  place-content: center;
  text-align: center;
}
.pl-value {
  font-family: var(--ss-font-display);
  font-size: 2.2rem;
  font-weight: 700;
  line-height: 1;
}
.plan-enter-active,
.plan-leave-active {
  transition: all 0.3s ease;
}
.plan-enter-from,
.plan-leave-to {
  opacity: 0;
  transform: translateY(10px);
}
@media (max-width: 900px) {
  .planner {
    padding: 22px;
  }
  .planner-grid {
    grid-template-columns: 1fr;
  }
}
</style>
