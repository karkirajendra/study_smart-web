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
interface Subject { id: number; name: string; mastery: number; topics: number; mastered: number; started: number }
interface Summary {
  week_minutes: number; streak_days: number; cards_due: number; mastered_threshold: number
  next_deadline: { title: string; deadline: string; days_left: number; remaining_minutes: number } | null
  subjects: Subject[]
}
interface Forecast { date: string; provisional: boolean; planned_minutes: number; capacity_minutes: number; warnings: number }

const props = defineProps<{
  date: string; plan: Plan; due_reviews: number; deadlines: Deadline[]; has_subjects: boolean
  missed: { count: number; minutes: number }; forecast?: Forecast[]; summary: Summary; greeting: string
}>()

const page = usePage()
const firstName = computed(() => (props.greeting ?? '').split(' ')[0] || 'there')
const hello = computed(() => {
  const h = new Date().getHours()

  return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening'
})
const dateLabel = computed(() => new Date(props.date + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' }))

const openWhy = ref<number | null>(null)
const factors: { key: keyof Components; label: string; hint: string }[] = [
  { key: 'weakness', label: 'Weakness', hint: '100 minus your mastery; unknown topics count as 50' },
  { key: 'urgency', label: 'Urgency', hint: 'Due today or overdue is 100; falls by 10 for each day away' },
  { key: 'importance', label: 'Importance', hint: 'Set by the content team for this topic' },
  { key: 'revision', label: 'Revision', hint: 'Share of this topic\'s cards that are due' },
]
const moveOpen = ref<number | null>(null)
const moveDate = reactive({ date: '' })
const move = (item: Item) => { router.post(route('studysmart.plan.reschedule', item.id), { date: moveDate.date }, { preserveScroll: true, onSuccess: () => { moveOpen.value = null } }) }
const catchUp = () => router.post(route('studysmart.plan.catch-up'), {}, { preserveScroll: true })

const clock = (m: number) => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`
const typeMeta: Record<string, { icon: string; color: string; label: string }> = {
  task: { icon: 'ri-task-line', color: 'error', label: 'Deadline work' },
  review: { icon: 'ri-stack-line', color: 'warning', label: 'Flashcards' },
  learning: { icon: 'ri-book-open-line', color: 'primary', label: 'Study' },
}
const statusColor: Record<string, string> = { pending: 'default', in_progress: 'info', completed: 'success', skipped: 'warning' }

const done = computed(() => props.plan.items.filter(i => i.status === 'completed').reduce((s, i) => s + (i.actual_minutes ?? i.planned_minutes), 0))
const progress = computed(() => (props.plan.planned_minutes ? Math.round((100 * done.value) / props.plan.planned_minutes) : 0))
const openItems = computed(() => props.plan.items.filter(i => i.status === 'pending' || i.status === 'in_progress').length)

const setStatus = (item: Item, status: string) =>
  router.patch(route('studysmart.plan.item', item.id), { status }, { preserveScroll: true })
const regenerate = () => router.post(route('studysmart.plan.regenerate'), { date: props.date }, { preserveScroll: true })

const dayLabel = (d: string) => new Date(d + 'T00:00:00').toLocaleDateString(undefined, { weekday: 'short', day: 'numeric' })
const maxForecast = computed(() => Math.max(1, ...(props.forecast ?? []).map(f => Math.max(f.planned_minutes, f.capacity_minutes))))
const subjectsProgress = computed(() => props.summary.subjects)
const deadlineDays = (d: string) => {
  const diff = Math.round((new Date(d + 'T00:00:00').getTime() - new Date(props.date + 'T00:00:00').getTime()) / 86400000)

  return diff === 0 ? 'Due today' : diff === 1 ? 'Due tomorrow' : `Due in ${diff} days`
}
const hasFlash = computed(() => (page.props.flash as { status?: string } | undefined)?.status)
</script>

<template>
  <div>
    <!-- Greeting -->
    <div class="d-flex flex-wrap align-center ga-3 mb-6">
      <div>
        <div class="text-body-2 text-medium-emphasis">{{ dateLabel }}</div>
        <h1 class="text-h4 font-weight-bold">{{ hello }}, {{ firstName }}</h1>
      </div>
      <v-spacer />
      <v-btn variant="tonal" color="primary" prepend-icon="ri-refresh-line" class="text-none" @click="regenerate">Regenerate plan</v-btn>
    </div>

    <v-alert v-if="hasFlash" type="success" variant="tonal" class="mb-4" density="comfortable">{{ hasFlash }}</v-alert>
    <v-alert v-if="!has_subjects" type="info" variant="tonal" class="mb-6" prepend-icon="ri-rocket-line">
      New here? <Link :href="route('studysmart.onboarding')" class="font-weight-medium">Follow the setup checklist</Link> to choose subjects, set your time and take a first quiz.
    </v-alert>

    <!-- Stat tiles -->
    <v-row dense class="mb-2">
      <v-col cols="6" md="4" xl="2">
        <v-card rounded="xl" variant="flat" color="primary" class="pa-4 h-100 stat-tile">
          <div class="text-caption opacity-80">Planned today</div>
          <div class="d-flex align-center justify-space-between mt-1">
            <div>
              <div class="text-h5 font-weight-bold">{{ plan.planned_minutes }} min</div>
              <div class="text-caption opacity-80">of {{ plan.capacity_minutes }} available</div>
            </div>
            <v-progress-circular :model-value="progress" :size="46" :width="5" color="white" aria-label="Share of today's plan done">
              <span class="text-caption">{{ progress }}%</span>
            </v-progress-circular>
          </div>
        </v-card>
      </v-col>
      <v-col cols="6" md="4" xl="2">
        <v-card rounded="xl" variant="outlined" class="pa-4 h-100">
          <div class="d-flex align-center ga-2 text-caption text-medium-emphasis"><v-icon icon="ri-check-double-line" size="16" color="success" /> Done today</div>
          <div class="text-h5 font-weight-bold mt-1">{{ done }} min</div>
          <div class="text-caption text-medium-emphasis">{{ openItems }} item(s) still to do</div>
        </v-card>
      </v-col>
      <v-col cols="6" md="4" xl="2">
        <v-card rounded="xl" variant="outlined" class="pa-4 h-100">
          <div class="d-flex align-center ga-2 text-caption text-medium-emphasis"><v-icon icon="ri-fire-line" size="16" color="deep-orange" /> Study streak</div>
          <div class="text-h5 font-weight-bold mt-1">{{ summary.streak_days }} {{ summary.streak_days === 1 ? 'day' : 'days' }}</div>
          <div class="text-caption text-medium-emphasis">{{ summary.streak_days ? 'Keep it going' : 'Finish one item to start a streak' }}</div>
        </v-card>
      </v-col>
      <v-col cols="6" md="4" xl="2">
        <v-card rounded="xl" variant="outlined" class="pa-4 h-100">
          <div class="d-flex align-center ga-2 text-caption text-medium-emphasis"><v-icon icon="ri-calendar-2-line" size="16" color="primary" /> This week</div>
          <div class="text-h5 font-weight-bold mt-1">{{ summary.week_minutes }} min</div>
          <div class="text-caption text-medium-emphasis">completed in the last 7 days</div>
        </v-card>
      </v-col>
      <v-col cols="6" md="4" xl="2">
        <v-card rounded="xl" variant="outlined" class="pa-4 h-100" :href="route('studysmart.reviews')" link>
          <div class="d-flex align-center ga-2 text-caption text-medium-emphasis"><v-icon icon="ri-stack-line" size="16" color="warning" /> Flashcards due</div>
          <div class="text-h5 font-weight-bold mt-1">{{ summary.cards_due }}</div>
          <div class="text-caption text-primary">Review now →</div>
        </v-card>
      </v-col>
      <v-col cols="6" md="4" xl="2">
        <v-card rounded="xl" variant="outlined" class="pa-4 h-100" :href="route('studysmart.tasks')" link>
          <div class="d-flex align-center ga-2 text-caption text-medium-emphasis"><v-icon icon="ri-alarm-warning-line" size="16" color="error" /> Next deadline</div>
          <template v-if="summary.next_deadline">
            <div class="text-subtitle-1 font-weight-bold mt-1 text-truncate">{{ summary.next_deadline.title }}</div>
            <div class="text-caption text-medium-emphasis">{{ deadlineDays(summary.next_deadline.deadline) }} · {{ summary.next_deadline.remaining_minutes }} min left</div>
          </template>
          <template v-else>
            <div class="text-subtitle-1 mt-1">None open</div>
            <div class="text-caption text-primary">Add a deadline →</div>
          </template>
        </v-card>
      </v-col>
    </v-row>

    <!-- Alerts about today -->
    <div class="mt-4">
      <v-alert v-if="plan.capacity_minutes === 0" type="warning" variant="tonal" class="mb-3" prepend-icon="ri-time-line">
        No study time is set for today. <Link :href="route('studysmart.availability')" class="font-weight-medium">Add availability</Link>
      </v-alert>
      <v-alert v-for="warning in plan.warnings" :key="warning" type="warning" variant="tonal" class="mb-3">{{ warning }}</v-alert>
      <v-alert v-if="missed.count > 0" type="info" variant="tonal" class="mb-3" prepend-icon="ri-restart-line">
        You missed {{ missed.count }} item(s) ({{ missed.minutes }} min) in the last week.
        <template #append><v-btn size="small" variant="text" class="text-none" @click="catchUp">Catch up today</v-btn></template>
      </v-alert>
    </div>

    <v-row class="mt-2">
      <!-- Today's plan -->
      <v-col cols="12" lg="8">
        <v-card rounded="xl" variant="outlined" class="mb-6">
          <v-card-item class="pb-0">
            <v-card-title class="text-h6 font-weight-bold">Today's plan</v-card-title>
            <v-card-subtitle>Each item shows why it is here. Tick it off as you go.</v-card-subtitle>
          </v-card-item>
          <v-card-text class="pt-4">
            <div v-if="plan.items.length === 0" class="text-center py-8">
              <v-avatar color="primary" variant="tonal" size="56" class="mb-3"><v-icon icon="ri-calendar-todo-line" size="28" /></v-avatar>
              <div class="text-subtitle-1 font-weight-bold">Nothing scheduled</div>
              <div class="text-body-2 text-medium-emphasis">Add subjects or availability, then regenerate the plan.</div>
            </div>
            <div v-else class="d-flex flex-column ga-3">
              <div
                v-for="item in plan.items"
                :key="item.id"
                class="plan-item d-flex ga-3 pa-3 rounded-lg"
                :class="{ 'plan-done': item.status === 'completed' }"
              >
                <div class="plan-time text-caption text-medium-emphasis text-no-wrap pt-1">{{ clock(item.start_minute) }}<br>{{ clock(item.end_minute) }}</div>
                <v-avatar :color="(typeMeta[item.item_type] ?? typeMeta.learning).color" variant="tonal" size="40" class="flex-shrink-0">
                  <v-icon :icon="(typeMeta[item.item_type] ?? typeMeta.learning).icon" size="20" />
                </v-avatar>
                <div class="flex-grow-1" style="min-width: 0">
                  <div class="d-flex align-center flex-wrap ga-2">
                    <span class="text-body-1 font-weight-medium" :class="{ 'text-decoration-line-through': item.status === 'completed' }">{{ item.title }}</span>
                    <v-chip size="x-small" variant="outlined">{{ item.planned_minutes }} min</v-chip>
                    <v-chip size="x-small" :color="statusColor[item.status]" variant="tonal">{{ item.status.replace('_', ' ') }}</v-chip>
                  </div>
                  <div class="text-body-2 text-medium-emphasis mt-1">{{ item.reason }}</div>
                  <v-btn v-if="item.explanation" size="x-small" variant="text" class="px-0 mt-1 text-none" @click.stop="openWhy = openWhy === item.id ? null : item.id">Why this?</v-btn>
                  <div v-if="openWhy === item.id && item.explanation" class="mt-2" style="max-width: 440px">
                    <div class="text-caption mb-1">Priority {{ item.priority }} of 100, from four factors:</div>
                    <div v-for="f in factors" :key="f.key" class="mb-1">
                      <div class="d-flex justify-space-between text-caption"><span :title="f.hint">{{ f.label }}</span><span>{{ Math.round(item.explanation[f.key]) }}</span></div>
                      <v-progress-linear :model-value="item.explanation[f.key]" height="6" rounded color="primary" :aria-label="f.label" />
                    </div>
                    <div class="text-caption text-medium-emphasis">Weights: weakness 40%, urgency 30%, importance 20%, revision 10%.</div>
                  </div>
                  <div v-if="item.status === 'pending' || item.status === 'in_progress'" class="d-flex flex-wrap ga-1 mt-2">
                    <v-btn v-if="item.status === 'pending'" size="small" variant="tonal" class="text-none" @click="setStatus(item, 'in_progress')">Start</v-btn>
                    <v-btn size="small" color="success" variant="flat" class="text-none" @click="setStatus(item, 'completed')">Done</v-btn>
                    <v-btn size="small" variant="text" class="text-none" @click="setStatus(item, 'skipped')">Skip</v-btn>
                    <v-btn size="small" variant="text" class="text-none" @click="moveOpen = item.id">Move</v-btn>
                  </div>
                </div>
              </div>
            </div>
          </v-card-text>
        </v-card>

        <v-card v-if="plan.deferred.length" rounded="xl" variant="outlined">
          <v-card-item><v-card-title class="font-weight-bold">Not scheduled today</v-card-title></v-card-item>
          <v-list density="compact">
            <v-list-item v-for="d in plan.deferred" :key="d.title" :title="d.title" :subtitle="d.reason" prepend-icon="ri-information-line" />
          </v-list>
        </v-card>
      </v-col>

      <!-- Side column -->
      <v-col cols="12" lg="4">
        <v-card rounded="xl" variant="outlined" class="mb-6">
          <v-card-item>
            <v-card-title class="font-weight-bold">Your subjects</v-card-title>
            <v-card-subtitle>Average mastery across each subject's topics</v-card-subtitle>
          </v-card-item>
          <v-card-text>
            <div v-if="subjectsProgress.length === 0" class="text-body-2 text-medium-emphasis">
              Choose subjects in <Link :href="route('studysmart.subjects')">Subjects</Link> to see your progress here.
            </div>
            <div v-for="s in subjectsProgress" :key="s.id" class="mb-4">
              <div class="d-flex justify-space-between align-center mb-1">
                <span class="text-body-2 font-weight-medium">{{ s.name }}</span>
                <span class="text-caption text-medium-emphasis">{{ s.mastery }}%</span>
              </div>
              <v-progress-linear :model-value="s.mastery" height="8" rounded :color="s.mastery >= summary.mastered_threshold ? 'success' : 'primary'" :aria-label="`${s.name} mastery`" />
              <div class="text-caption text-medium-emphasis mt-1">{{ s.mastered }} of {{ s.topics }} topics mastered (at {{ summary.mastered_threshold }}% or more) · {{ s.started }} started</div>
            </div>
            <Link v-if="subjectsProgress.length" :href="route('studysmart.analytics')" class="text-body-2">Full progress →</Link>
          </v-card-text>
        </v-card>

        <v-card v-if="forecast && forecast.length" rounded="xl" variant="outlined" class="mb-6">
          <v-card-item>
            <v-card-title class="font-weight-bold">Next seven days</v-card-title>
            <v-card-subtitle>Planned against available time</v-card-subtitle>
          </v-card-item>
          <v-card-text>
            <div class="week-bars">
              <div v-for="f in forecast" :key="f.date" class="week-col">
                <div class="week-track">
                  <div class="week-cap" :style="{ height: (f.capacity_minutes / maxForecast) * 100 + '%' }" />
                  <div class="week-fill" :class="{ 'week-warn': f.warnings > 0 }" :style="{ height: (f.planned_minutes / maxForecast) * 100 + '%' }" />
                </div>
                <div class="text-caption mt-1">{{ dayLabel(f.date) }}</div>
              </div>
            </div>
            <div class="text-caption text-medium-emphasis mt-3">Dark bar: planned. Light outline: available time. Amber: warnings.{{ forecast.some(f => f.provisional) ? ' Provisional until a plan is saved.' : '' }}</div>
          </v-card-text>
        </v-card>

        <v-card rounded="xl" variant="outlined">
          <v-card-item>
            <v-card-title class="font-weight-bold">Upcoming deadlines</v-card-title>
          </v-card-item>
          <v-list density="comfortable">
            <v-list-item v-for="d in deadlines" :key="d.id" :title="d.title" :subtitle="`${deadlineDays(d.deadline)} · ${d.remaining_minutes} min left`" prepend-icon="ri-flag-line" />
            <v-list-item v-if="deadlines.length === 0" title="No open deadlines" subtitle="Add assignments and exams so the plan can protect them." prepend-icon="ri-flag-line" />
          </v-list>
          <v-card-actions><v-btn :to="route('studysmart.tasks')" variant="text" class="text-none">Manage tasks</v-btn></v-card-actions>
        </v-card>
      </v-col>
    </v-row>

    <v-dialog :model-value="moveOpen !== null" max-width="380" @update:model-value="moveOpen = null">
      <v-card rounded="xl">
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

<style scoped>
.stat-tile {
  position: relative;
  overflow: hidden;
}
.plan-item {
  border: 1px solid rgb(var(--v-theme-on-surface), 0.08);
  background: rgb(var(--v-theme-surface));
}
.plan-done {
  opacity: 0.7;
  background: rgb(var(--v-theme-success), 0.06);
}
.plan-time {
  width: 46px;
  line-height: 1.3;
}
.week-bars {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 6px;
  align-items: end;
}
.week-col {
  text-align: center;
}
.week-track {
  position: relative;
  height: 120px;
  border-radius: 8px;
  background: rgb(var(--v-theme-on-surface), 0.04);
  overflow: hidden;
}
.week-cap {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  border: 1.5px dashed rgb(var(--v-theme-primary), 0.5);
  border-radius: 8px 8px 0 0;
  box-sizing: border-box;
}
.week-fill {
  position: absolute;
  left: 18%;
  right: 18%;
  bottom: 0;
  background: rgb(var(--v-theme-primary));
  border-radius: 6px 6px 0 0;
}
.week-warn {
  background: rgb(var(--v-theme-warning));
}
</style>
