<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { showSuccess } from '@/composable/useSnotify'

const page = usePage()
const drawer = ref(true)
const user = computed(() => (page.props.auth as { user?: { name: string; can_manage_content: boolean } | null } | undefined)?.user)
const status = computed(() => (page.props.flash as { status?: string } | undefined)?.status)
const unread = computed(() => (page.props.notifications_unread as number | undefined) ?? 0)

watch(status, (value) => { if (value) showSuccess(value) }, { immediate: true })

const nav = [
  { title: 'Today', name: 'studysmart.dashboard', icon: 'ri-calendar-check-line' },
  { title: 'Subjects', name: 'studysmart.subjects', icon: 'ri-book-open-line' },
  { title: 'Learning path', name: 'studysmart.path', icon: 'ri-route-line' },
  { title: 'Availability', name: 'studysmart.availability', icon: 'ri-time-line' },
  { title: 'Tasks & deadlines', name: 'studysmart.tasks', icon: 'ri-task-line' },
  { title: 'Flashcards', name: 'studysmart.reviews', icon: 'ri-stack-line' },
  { title: 'Analytics', name: 'studysmart.analytics', icon: 'ri-bar-chart-line' },
  { title: 'Notifications', name: 'studysmart.notifications', icon: 'ri-notification-3-line' },
]

const isActive = (name: string) => route().current(name) || route().current(`${name}.*`)

const logout = () => router.post(route('studysmart.logout'))
</script>

<template>
  <v-app>
    <v-app-bar flat border>
      <v-app-bar-nav-icon aria-label="Open navigation menu" @click="drawer = !drawer" />
      <Link :href="route('studysmart.dashboard')" class="d-flex align-center ml-2 text-decoration-none">
        <img src="/images/studysmart-logo.svg" alt="StudySmart" height="34" />
      </Link>
      <v-spacer />
      <span class="text-body-2 mr-3 d-none d-sm-inline">{{ user?.name }}</span>
      <v-btn :href="route('studysmart.notifications')" variant="text" :aria-label="`Notifications, ${unread} unread`" class="mr-1">
        <v-badge :content="unread || undefined" :model-value="unread > 0" color="error" floating>
          <v-icon icon="ri-notification-3-line" />
        </v-badge>
      </v-btn>
      <v-menu>
        <template #activator="{ props }">
          <v-btn v-bind="props" icon="ri-user-line" variant="text" aria-label="Account menu" />
        </template>
        <v-list density="compact" min-width="200">
          <v-list-item :to="route('studysmart.profile')" title="Profile" prepend-icon="ri-profile-line" />
          <v-list-item :to="route('studysmart.security')" title="Password & 2FA" prepend-icon="ri-shield-keyhole-line" />
          <v-divider class="my-1" />
          <v-list-item title="Sign out" prepend-icon="ri-logout-box-r-line" @click="logout" />
        </v-list>
      </v-menu>
    </v-app-bar>

    <v-navigation-drawer v-model="drawer" :permanent="$vuetify.display.mdAndUp">
      <v-list nav density="comfortable" role="navigation" aria-label="Main">
        <v-list-item
          v-for="item in nav"
          :key="item.name"
          :title="item.title"
          :prepend-icon="item.icon"
          :active="!!isActive(item.name)"
          :href="route(item.name)"
          rounded="lg"
        />
      </v-list>
    </v-navigation-drawer>

    <v-main>
      <v-container fluid class="pa-4 pa-md-6" style="max-width: 1200px">
        <slot />
      </v-container>
    </v-main>
  </v-app>
</template>
