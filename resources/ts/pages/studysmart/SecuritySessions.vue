<script setup lang="ts">
import { reactive } from 'vue'
import { router, useForm } from '@inertiajs/vue3'

interface Session { key: string; device: string; ip: string | null; last_active: string; current: boolean }
defineProps<{ sessions: Session[] }>()

const signOut = (s: Session) => router.delete(route('studysmart.security.sessions.revoke', s.key), { preserveScroll: true })
const others = useForm({ password: '' })
const signOutOthers = () => others.post(route('studysmart.security.sessions.others'), { preserveScroll: true, onSuccess: () => others.reset() })

const exportData = () => { window.location.href = route('studysmart.account.export') }
const del = reactive({ open: false })
const deleteForm = useForm({ password: '', confirm: '' })
const deleteAccount = () => deleteForm.delete(route('studysmart.account.destroy'))
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">Where you are signed in</h1>
    <v-card rounded="lg" variant="outlined" class="mb-6">
      <v-list lines="two">
        <v-list-item v-for="s in sessions" :key="s.key" :title="s.device" :subtitle="`${s.ip ?? 'unknown address'} · active ${s.last_active}`">
          <template #append>
            <v-chip v-if="s.current" size="small" color="success" variant="tonal" class="mr-2">This device</v-chip>
            <v-btn v-else size="small" variant="text" color="error" @click="signOut(s)">Sign out</v-btn>
          </template>
        </v-list-item>
      </v-list>
    </v-card>

    <v-card rounded="lg" variant="outlined" class="pa-4 mb-6">
      <v-card-title class="px-0">Sign out everywhere else</v-card-title>
      <v-form @submit.prevent="signOutOthers">
        <v-text-field v-model="others.password" label="Password" type="password" :error-messages="others.errors.password" />
        <v-btn type="submit" color="primary" variant="tonal" :loading="others.processing">Sign out other devices</v-btn>
      </v-form>
    </v-card>

    <v-card rounded="lg" variant="outlined" class="pa-4 mb-6">
      <v-card-title class="px-0">Your data</v-card-title>
      <p class="text-body-2 mb-3">Download everything StudySmart holds about you as a JSON file: profile, plans, assessments, flashcards, notifications and the emails sent to you.</p>
      <v-btn variant="tonal" prepend-icon="ri-download-2-line" @click="exportData">Download my data</v-btn>
    </v-card>

    <v-card rounded="lg" variant="outlined" color="error" class="pa-4">
      <v-card-title class="px-0 text-error">Delete account</v-card-title>
      <p class="text-body-2 mb-3">This permanently removes your account and study data. Audit records of admin changes are kept, without your name.</p>
      <v-btn v-if="!del.open" color="error" variant="outlined" @click="del.open = true">Delete my account</v-btn>
      <v-form v-else @submit.prevent="deleteAccount">
        <v-text-field v-model="deleteForm.password" label="Password" type="password" :error-messages="deleteForm.errors.password" />
        <v-text-field v-model="deleteForm.confirm" label="Type DELETE to confirm" :error-messages="deleteForm.errors.confirm" />
        <v-btn type="submit" color="error" :loading="deleteForm.processing">Permanently delete</v-btn>
      </v-form>
    </v-card>
  </div>
</template>
