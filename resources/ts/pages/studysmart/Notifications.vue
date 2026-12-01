<script setup lang="ts">
import { computed } from 'vue'
import { router } from '@inertiajs/vue3'

interface Row { id: number; type: string; title: string; body: string | null; read: boolean; day: 'today' | 'yesterday' | 'this_week' | 'earlier'; day_label: string | null; time: string | null }
interface Page { data: Row[]; links: { url: string | null; label: string; active: boolean }[] }
const props = defineProps<{ notifications: Page; counts: { unread: number; total: number }; unreadOnly: boolean }>()

/** Icon, colour and plain name for each kind of notification. */
const kinds: Record<string, { icon: string; color: string; label: string }> = {
  daily_plan: { icon: 'ri-calendar-check-line', color: 'primary', label: 'Daily plan' },
  deadline: { icon: 'ri-alarm-warning-line', color: 'error', label: 'Deadline' },
  review_backlog: { icon: 'ri-stack-line', color: 'warning', label: 'Revision' },
  plan: { icon: 'ri-refresh-line', color: 'info', label: 'Plan update' },
}
const kindOf = (type: string) => kinds[type] ?? { icon: 'ri-notification-3-line', color: 'secondary', label: 'Update' }

const dayTitle: Record<Row['day'], string> = { today: 'Today', yesterday: 'Yesterday', this_week: 'Earlier this week', earlier: 'Earlier' }
const groups = computed(() => {
  const order: Row['day'][] = ['today', 'yesterday', 'this_week', 'earlier']

  return order
    .map(day => ({ day, title: dayTitle[day], items: props.notifications.data.filter(n => n.day === day) }))
    .filter(g => g.items.length > 0)
})

const open = (n: Row) => {
  if (!n.read) router.post(route('studysmart.notifications.read', n.id), {}, { preserveScroll: true })
}
const markAll = () => router.post(route('studysmart.notifications.read-all'), {}, { preserveScroll: true })
const filter = (unread: boolean) => router.get(route('studysmart.notifications'), unread ? { unread: 1 } : {}, { preserveState: true, preserveScroll: true })
</script>

<template>
  <div style="max-width: 880px">
    <div class="d-flex flex-wrap align-center ga-3 mb-6">
      <div>
        <h1 class="text-h5 font-weight-bold">Notifications</h1>
        <p class="text-body-2 text-medium-emphasis mb-0">Plan updates, deadlines and revision reminders.</p>
      </div>
      <v-spacer />
      <v-btn-toggle :model-value="unreadOnly ? 'unread' : 'all'" mandatory density="comfortable" variant="outlined" divided>
        <v-btn value="all" @click="filter(false)">All ({{ counts.total }})</v-btn>
        <v-btn value="unread" @click="filter(true)">Unread ({{ counts.unread }})</v-btn>
      </v-btn-toggle>
      <v-btn variant="tonal" color="primary" prepend-icon="ri-check-double-line" :disabled="counts.unread === 0" @click="markAll">Mark all read</v-btn>
    </div>

    <v-card v-if="notifications.data.length === 0" rounded="xl" variant="flat" class="pa-10 text-center" color="surface-variant">
      <v-avatar color="primary" variant="tonal" size="64" class="mb-4"><v-icon icon="ri-notification-off-line" size="32" /></v-avatar>
      <div class="text-h6 mb-1">{{ unreadOnly ? 'No unread notifications' : 'You are all caught up' }}</div>
      <div class="text-body-2 text-medium-emphasis">Reminders about your plan, deadlines and revision will appear here.</div>
    </v-card>

    <section v-for="group in groups" :key="group.day" class="mb-6">
      <div class="text-overline text-medium-emphasis mb-2">{{ group.title }}</div>
      <v-card rounded="xl" variant="outlined">
        <div v-for="(n, i) in group.items" :key="n.id">
          <v-divider v-if="i > 0" />
          <button
            type="button"
            class="notice-row d-flex w-100 align-start ga-4 pa-4 text-left"
            :class="{ 'notice-unread': !n.read }"
            @click="open(n)"
          >
            <v-avatar :color="kindOf(n.type).color" variant="tonal" size="42" class="flex-shrink-0">
              <v-icon :icon="kindOf(n.type).icon" />
            </v-avatar>
            <div class="flex-grow-1" style="min-width: 0">
              <div class="d-flex align-center ga-2 mb-1">
                <span class="text-caption text-medium-emphasis">{{ kindOf(n.type).label }}</span>
                <v-chip v-if="!n.read" size="x-small" color="primary" variant="flat">New</v-chip>
                <v-spacer />
                <span class="text-caption text-medium-emphasis text-no-wrap">{{ n.time }}</span>
              </div>
              <div class="text-subtitle-1" :class="{ 'font-weight-bold': !n.read }">{{ n.title }}</div>
              <div v-if="n.body" class="text-body-2 text-medium-emphasis mt-1">{{ n.body }}</div>
            </div>
          </button>
        </div>
      </v-card>
    </section>

    <div v-if="notifications.links.length > 3" class="d-flex justify-center ga-1 flex-wrap">
      <template v-for="link in notifications.links" :key="link.label">
        <v-btn v-if="link.url" size="small" :variant="link.active ? 'flat' : 'text'" :color="link.active ? 'primary' : undefined" :href="link.url" v-html="link.label" />
      </template>
    </div>
  </div>
</template>

<style scoped>
.notice-row {
  background: transparent;
  border: 0;
  cursor: pointer;
  font: inherit;
  color: inherit;
  transition: background 0.15s ease;
}
.notice-row:hover,
.notice-row:focus-visible {
  background: rgb(var(--v-theme-on-surface), 0.04);
}
.notice-unread {
  background: rgb(var(--v-theme-primary), 0.06);
}
</style>
