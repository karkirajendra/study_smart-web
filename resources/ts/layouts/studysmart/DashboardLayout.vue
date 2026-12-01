<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { showSuccess } from '@/composable/useSnotify'
import { text, useBrandColours, useSite } from '../../composables/useSite'

useBrandColours()
const page = usePage()
const site = useSite()
const drawer = ref(true)
const user = computed(() => (page.props.auth as { user?: { name: string; email: string; can_manage_content: boolean } | null } | undefined)?.user)
const status = computed(() => (page.props.flash as { status?: string } | undefined)?.status)
const unread = computed(() => (page.props.notifications_unread as number | undefined) ?? 0)
const impersonating = computed(() => page.props.impersonating as { by: string; student: string } | null | undefined)
const logo = computed(() => text(site.value, 'brand.logo', '/images/studysmart-logo.svg'))
const initials = computed(() => (user.value?.name ?? '?').split(' ').map(p => p[0]).join('').slice(0, 2).toUpperCase())

watch(status, (value) => { if (value) showSuccess(value) }, { immediate: true })

interface Item { title: string; name: string; icon: string }
const groups: { title: string; items: Item[] }[] = [
  {
    title: 'Study',
    items: [
      { title: 'Today', name: 'studysmart.dashboard', icon: 'ri-home-smile-line' },
      { title: 'Subjects', name: 'studysmart.subjects', icon: 'ri-book-open-line' },
      { title: 'Learning path', name: 'studysmart.path', icon: 'ri-route-line' },
      { title: 'Flashcards', name: 'studysmart.reviews', icon: 'ri-stack-line' },
      { title: 'Tasks and deadlines', name: 'studysmart.tasks', icon: 'ri-task-line' },
      { title: 'Availability', name: 'studysmart.availability', icon: 'ri-time-line' },
    ],
  },
  {
    title: 'Progress',
    items: [
      { title: 'Analytics', name: 'studysmart.analytics', icon: 'ri-bar-chart-2-line' },
      { title: 'Weekly review', name: 'studysmart.review.week', icon: 'ri-calendar-2-line' },
    ],
  },
  {
    title: 'Account',
    items: [
      { title: 'Notifications', name: 'studysmart.notifications', icon: 'ri-notification-3-line' },
      { title: 'Profile', name: 'studysmart.profile', icon: 'ri-user-line' },
      { title: 'Password and 2FA', name: 'studysmart.security', icon: 'ri-shield-keyhole-line' },
    ],
  },
]

const isActive = (name: string) => route().current(name) || route().current(`${name}.*`)
const logout = () => router.post(route('studysmart.logout'))
const stopViewing = () => router.post(route('studysmart.impersonate.stop'))
</script>

<template>
  <v-app>
    <v-app-bar flat border color="surface" class="app-bar">
      <v-app-bar-nav-icon aria-label="Open navigation menu" @click="drawer = !drawer" />
      <Link :href="route('studysmart.dashboard')" class="d-flex align-center ml-2 text-decoration-none" aria-label="Today">
        <img :src="logo" alt="StudySmart" width="150" height="30" />
      </Link>
      <v-spacer />
      <v-btn :href="route('studysmart.notifications')" variant="text" :aria-label="`Notifications, ${unread} unread`" class="mr-1">
        <v-badge :content="unread || undefined" :model-value="unread > 0" color="error" floating>
          <v-icon icon="ri-notification-3-line" />
        </v-badge>
      </v-btn>
      <v-menu location="bottom end">
        <template #activator="{ props: menuProps }">
          <v-btn v-bind="menuProps" variant="text" class="px-2 ml-1" aria-label="Account menu">
            <v-avatar color="primary" size="32" class="mr-2"><span class="text-caption">{{ initials }}</span></v-avatar>
            <span class="text-body-2 d-none d-md-inline">{{ user?.name }}</span>
          </v-btn>
        </template>
        <v-card min-width="240" rounded="lg">
          <v-card-item>
            <v-card-title class="text-body-1">{{ user?.name }}</v-card-title>
            <v-card-subtitle>{{ user?.email }}</v-card-subtitle>
          </v-card-item>
          <v-divider />
          <v-list density="compact" nav>
            <v-list-item :to="route('studysmart.profile')" title="Profile" prepend-icon="ri-profile-line" />
            <v-list-item :to="route('studysmart.security')" title="Password and 2FA" prepend-icon="ri-shield-keyhole-line" />
            <v-divider class="my-1" />
            <v-list-item title="Sign out" prepend-icon="ri-logout-box-r-line" @click="logout" />
          </v-list>
        </v-card>
      </v-menu>
    </v-app-bar>

    <v-navigation-drawer v-model="drawer" :permanent="$vuetify.display.mdAndUp">
      <v-list nav density="comfortable" role="navigation" aria-label="Main">
        <template v-for="group in groups" :key="group.title">
          <v-list-subheader class="text-overline">{{ group.title }}</v-list-subheader>
          <v-list-item
            v-for="item in group.items"
            :key="item.name"
            :title="item.title"
            :prepend-icon="item.icon"
            :active="!!isActive(item.name)"
            :href="route(item.name)"
            rounded="lg"
            density="compact"
          />
        </template>
      </v-list>
    </v-navigation-drawer>

    <v-main class="app-main">
      <v-alert
        v-if="impersonating"
        type="warning"
        variant="flat"
        rounded="0"
        class="impersonation-bar"
        role="status"
        density="comfortable"
      >
        <div class="d-flex flex-wrap align-center ga-2 w-100">
          <span>You are viewing this account as support: <strong>{{ impersonating.student }}</strong>. Changes to the password and two-factor sign-in are blocked.</span>
          <v-spacer />
          <v-btn size="small" variant="flat" color="surface" class="text-none" @click="stopViewing">Stop viewing</v-btn>
        </div>
      </v-alert>
      <v-container fluid class="pa-4 pa-md-8" style="max-width: 1240px">
        <slot />
      </v-container>
    </v-main>
  <!-- Global toast and confirm dialog (same setup as the consultancy portal) -->
    <Vue3ConfirmDialogBox />
    <Vue3Notify />
  </v-app>
</template>

<style scoped>
.app-bar {
  backdrop-filter: saturate(160%) blur(8px);
}
.app-main {
  background: linear-gradient(180deg, rgb(var(--v-theme-primary), 0.05), transparent 260px), rgb(var(--v-theme-background));
}
</style>
