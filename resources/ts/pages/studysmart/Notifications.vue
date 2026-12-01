<script setup lang="ts">
import { router } from '@inertiajs/vue3'

interface Row { id: number; type: string; title: string; body: string | null; read: boolean; created_at: string }
interface Page { data: Row[]; links: { url: string | null; label: string; active: boolean }[] }
defineProps<{ notifications: Page }>()

const icon: Record<string, string> = { daily_plan: 'ri-calendar-check-line', deadline: 'ri-alarm-line', review_backlog: 'ri-stack-line', plan: 'ri-refresh-line' }
const markRead = (n: Row) => { if (!n.read) router.post(route('studysmart.notifications.read', n.id), {}, { preserveScroll: true }) }
const markAll = () => router.post(route('studysmart.notifications.read-all'), {}, { preserveScroll: true })
</script>

<template>
  <div>
    <div class="d-flex align-center mb-4">
      <h1 class="text-h5">Notifications</h1>
      <v-spacer />
      <v-btn variant="tonal" prepend-icon="ri-check-double-line" @click="markAll">Mark all as read</v-btn>
    </div>
    <v-card rounded="lg" variant="outlined">
      <v-list lines="two">
        <v-list-item v-for="n in notifications.data" :key="n.id" :prepend-icon="icon[n.type] ?? 'ri-notification-3-line'" :class="{ 'bg-surface-variant': !n.read }" @click="markRead(n)">
          <v-list-item-title :class="{ 'font-weight-bold': !n.read }">{{ n.title }}</v-list-item-title>
          <v-list-item-subtitle>{{ n.body }}<span v-if="n.body"> · </span>{{ n.created_at }}</v-list-item-subtitle>
        </v-list-item>
        <v-list-item v-if="notifications.data.length === 0" title="You are all caught up" subtitle="Reminders, deadlines and review nudges appear here." />
      </v-list>
    </v-card>
    <div class="d-flex justify-center ga-1 mt-4 flex-wrap">
      <template v-for="link in notifications.links" :key="link.label">
        <v-btn v-if="link.url" size="small" :variant="link.active ? 'flat' : 'text'" :color="link.active ? 'primary' : undefined" :href="link.url" v-html="link.label" />
      </template>
    </div>
  </div>
</template>
