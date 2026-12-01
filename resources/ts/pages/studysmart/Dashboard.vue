<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import AppDatePicker from '@/components/AppDatePicker.vue'
import { Link, router, usePage } from '@inertiajs/vue3'

interface Components { weakness: number; urgency: number; importance: number; revision: number }
interface Item {
  id: number; item_type: string; title: string; start_minute: number; end_minute: number
  planned_minutes: number; actual_minutes: number | null; priority: number | null; reason: string; status: string
  explanation: Components | null
}
interface Plan {
  id: number; plan_date: string; planned_minutes: number; capacity_minutes: number; items: Item[]
  warnings: string[]; deferred: { title: string; reason: string }[]
}
interface Deadline { id: number; title: string; deadline: string; remaining_minutes: number }

const props = defineProps<{ date: string; plan: Plan; due_reviews: number; deadlines: Deadline[]; has_subjects: boolean; missed: { count: number; minutes: number }; forecast?: unknown[] }>()
const openWhy = ref<number | null>(null)
const factors: { key: keyof Components; label: string; hint: string }[] = [
  { key: 'weakness', label: 'Weakness', hint: '100 minus your mastery; unknown topics count as 50' },
  { key: 'urgency', label: 'Urgency', hint: 'Due today or overdue is 100; falls by 10 for each day away' },
  { key: 'importance', label: 'Importance', hint: 'Set by the content team for this topic' },
  { key: 'revision', label: 'Revision', hint: 'Share of this topic\'s cards that are due' },
]
const forecast = computed(() => (props as unknown as { forecast: { date: string; provisional: boolean; planned_minutes: number; capacity_minutes: number; warnings: number }[] }).forecast ?? [])
const moveOpen = ref<number | null>(null)
const moveDate = reactive({ date: '' })
const move = (item: Item) => { router.post(route('studysmart.plan.reschedule', item.id), { date: moveDate.date }, { preserveScroll: true, onSuccess: () => { moveOpen.value = null } }) }
const catchUp = () => router.post(route('studysmart.plan.catch-up'), {}, { preserveScroll: true })
const page = usePage()

const clock = (m: number) => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`
const typeIcon: Record<string, string> = { task: 'ri-task-line', review: 'ri-stack-line', learning: 'ri-book-open-line' }
const statusColor: Record<string, string> = { pending: 'default', in_progress: 'info', completed: 'success', skipped: 'warning' }

const done = computed(() => props.plan.items.filter(i => i.status === 'completed').reduce((s, i) => s + (i.actual_minutes ?? i.planned_minutes), 0))
const progress = computed(() => (props.plan.planned_minutes ? Math.round((100 * done.value) / props.plan.planned_minutes) : 0))

const setStatus = (item: Item, status: string) =>
  router.patch(route('studysmart.plan.item', item.id), { status }, { preserveScroll: true })

const regenerate = () =>
  router.post(route('studysmart.plan.regenerate'), { date: props.date }, { preserveScroll: true })
</script>

<template>
  <div>
    <div class="d-flex flex-wrap align-center mb-4 ga-2">
      <div>
        <h1 class="text-h5">Today · {{ new Date(date + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'short' }) }}</h1>
        <div class="text-body-2 text-medium-emphasis">Your plan uses your availability, deadlines and due flashcards.</div>
      </div>
      <v-spacer />
      <v-btn variant="tonal" prepend-icon="ri-refresh-line" @click="regenerate">Regenerate plan</v-btn>
    </div>

    <v-alert v-if="!has_subjects" type="info" variant="tonal" class="mb-4">
      New here? <Link :href="route('studysmart.onboarding')">Follow the setup checklist</Link> to choose subjects, set your time and take a first quiz.
    </v-alert>

    <v-card rounded="lg" variant="outlined" class="mb-4 pa-3">
      <div class="text-subtitle-2 mb-2">Next seven days <span class="text-caption text-medium-emphasis">(provisional unless a plan is saved)</span></div>
      <div class="d-flex flex-wrap ga-2">
        <div v-for="f in forecast" :key="f.date" class="pa-2 rounded-lg bg-surface-variant" style="min-width: 110px">
          <div class="text-caption">{{ new Date(f.date + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }) }}</div>
          <div class="text-body-2 font-weight-medium">{{ f.planned_minutes }} / {{ f.capacity_minutes }} min</div>
          <div v-if="f.warnings" class="text-caption text-warning">{{ f.warnings }} warning(s)</div>
        </div>
      </div>
    </v-card>
    <v-alert v-if="plan.capacity_minutes === 0" type="warning" variant="tonal" class="mb-4">
      No study time is set for today. <Link :href="route('studysmart.availability')">Add availability</Link>
    </v-alert>
    <v-alert v-for="warning in plan.warnings" :key="warning" type="warning" variant="tonal" class="mb-3">{{ warning }}</v-alert>
    <v-alert v-if="missed.count > 0" type="info" variant="tonal" class="mb-3" prepend-icon="ri-restart-line">
      You missed {{ missed.count }} item(s) ({{ missed.minutes }} min) in the last week.
      <template #append><v-btn size="small" variant="text" @click="catchUp">Catch up today</v-btn></template>
    </v-alert>

    <v-row>
      <v-col cols="12" md="8">
        <v-card rounded="lg" variant="outlined" class="mb-4">
          <v-card-item>
            <v-card-title>Planned study</v-card-title>
            <v-card-subtitle>{{ plan.planned_minutes }} of {{ plan.capacity_minutes }} minutes planned · {{ done }} done</v-card-subtitle>
          </v-card-item>
          <v-card-text>
            <v-progress-linear :model-value="progress" color="success" rounded height="8" class="mb-4" aria-label="Plan progress" />
            <v-empty-state v-if="plan.items.length === 0" headline="Nothing scheduled" text="Add subjects or availability, then regenerate." />
            <v-list v-else lines="two" density="comfortable">
              <v-list-item v-for="item in plan.items" :key="item.id" rounded="lg" class="mb-2" :class="{ 'text-decoration-line-through text-medium-emphasis': item.status === 'completed' }">
                <template #prepend>
                  <v-icon :icon="typeIcon[item.item_type] ?? 'ri-circle-line'" class="mr-3" />
                </template>
                <v-list-item-title>{{ item.title }}</v-list-item-title>
                <v-list-item-subtitle>
                  {{ clock(item.start_minute) }}–{{ clock(item.end_minute) }} · {{ item.planned_minutes }} min · {{ item.reason }}
                  <v-btn v-if="item.explanation" size="x-small" variant="text" class="ml-1" @click.stop="openWhy = openWhy === item.id ? null : item.id">Why this?</v-btn>
                </v-list-item-subtitle>
                <div v-if="openWhy === item.id && item.explanation" class="mt-2 ml-1" style="max-width: 420px">
                  <div class="text-caption mb-1">Priority {{ item.priority }} of 100, from four factors:</div>
                  <div v-for="f in factors" :key="f.key" class="mb-1">
                    <div class="d-flex justify-space-between text-caption"><span :title="f.hint">{{ f.label }}</span><span>{{ Math.round(item.explanation[f.key]) }}</span></div>
                    <v-progress-linear :model-value="item.explanation[f.key]" height="6" rounded color="primary" :aria-label="f.label" />
                  </div>
                  <div class="text-caption text-medium-emphasis">Weights: weakness 40%, urgency 30%, importance 20%, revision 10%.</div>
                </div>
                <template #append>
                  <div class="d-flex align-center ga-1">
                    <v-chip size="small" :color="statusColor[item.status]" variant="tonal" class="mr-1">{{ item.status.replace('_', ' ') }}</v-chip>
                    <v-btn v-if="item.status === 'pending'" size="small" variant="text" @click="setStatus(item, 'in_progress')">Start</v-btn>
                    <v-btn v-if="item.status === 'pending' || item.status === 'in_progress'" size="small" color="success" variant="tonal" @click="setStatus(item, 'completed')">Done</v-btn>
                    <v-btn v-if="item.status === 'pending' || item.status === 'in_progress'" size="small" variant="text" @click="setStatus(item, 'skipped')">Skip</v-btn>
                    <v-btn v-if="item.status === 'pending' || item.status === 'in_progress'" size="small" variant="text" @click="moveOpen = item.id">Move</v-btn>
                  </div>
                </template>
              </v-list-item>
            </v-list>
          </v-card-text>
        </v-card>

        <v-card v-if="plan.deferred.length" rounded="lg" variant="outlined">
          <v-card-item><v-card-title>Not scheduled today</v-card-title></v-card-item>
          <v-list density="compact">
            <v-list-item v-for="d in plan.deferred" :key="d.title" :title="d.title" :subtitle="d.reason" />
          </v-list>
        </v-card>
      </v-col>

      <v-col cols="12" md="4">
        <v-card rounded="lg" variant="outlined" class="mb-4">
          <v-card-item><v-card-title>Due flashcards</v-card-title></v-card-item>
          <v-card-text>
            <div class="text-h4">{{ due_reviews }}</div>
            <div class="text-body-2 text-medium-emphasis mb-3">cards ready to review today</div>
            <v-btn :to="route('studysmart.reviews')" color="primary" variant="tonal" block>Review cards</v-btn>
          </v-card-text>
        </v-card>

        <v-card rounded="lg" variant="outlined">
          <v-card-item><v-card-title>Upcoming deadlines</v-card-title></v-card-item>
          <v-list density="compact">
            <v-list-item v-for="d in deadlines" :key="d.id" :title="d.title" :subtitle="`${d.deadline} · ${d.remaining_minutes} min left`" />
            <v-list-item v-if="deadlines.length === 0" title="No open deadlines" />
          </v-list>
          <v-card-actions><v-btn :to="route('studysmart.tasks')" variant="text">Manage tasks</v-btn></v-card-actions>
        </v-card>
      </v-col>
    </v-row>

    <v-dialog :model-value="moveOpen !== null" max-width="380" @update:model-value="moveOpen = null">
      <v-card rounded="lg">
        <v-card-title class="pa-4">Move to another day</v-card-title>
        <v-card-text>
          <AppDatePicker v-model="moveDate.date" label="New date" />
        </v-card-text>
        <v-card-actions class="pa-4">
          <v-spacer />
          <v-btn variant="text" @click="moveOpen = null">Cancel</v-btn>
          <v-btn color="primary" :disabled="!moveDate.date" @click="move(plan.items.find(i => i.id === moveOpen)!)">Move</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>
