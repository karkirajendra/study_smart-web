<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

interface Step { key: string; title: string; done: boolean; href: string | null }
defineProps<{ steps: Step[]; complete: boolean }>()
</script>

<template>
  <div style="max-width: 720px">
    <h1 class="text-h5 mb-1">Set up your study plan</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">Four steps. Each one unlocks a better first plan.</p>
    <v-alert v-if="complete" type="success" variant="tonal" class="mb-4">You are set up. <Link :href="route('studysmart.dashboard')">Go to today's plan</Link></v-alert>
    <v-card rounded="lg" variant="outlined">
      <v-list>
        <v-list-item v-for="(s, i) in steps" :key="s.key" :title="`${i + 1}. ${s.title}`" :prepend-icon="s.done ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line'" :class="{ 'text-medium-emphasis': s.done }">
          <template #append>
            <v-chip size="small" :color="s.done ? 'success' : 'default'" variant="tonal" class="mr-2">{{ s.done ? 'Done' : 'To do' }}</v-chip>
            <v-btn v-if="s.href" :href="s.href" size="small" variant="text" :aria-label="`Open ${s.title}`">Open</v-btn>
          </template>
        </v-list-item>
      </v-list>
    </v-card>
  </div>
</template>
