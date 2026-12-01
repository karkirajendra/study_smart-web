<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

defineProps<{
  eligible: { id: number; title: string }[]
  locked: { id: number; title: string; unmet: string[] }[]
  mastered: { id: number; title: string }[]
}>()
</script>

<template>
  <div>
    <h1 class="text-h5 mb-1">Learning path</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">A topic opens when every prerequisite, and their prerequisites, are mastered.</p>
    <v-row>
      <v-col cols="12" md="4">
        <v-card rounded="lg" variant="outlined" class="h-100">
          <v-card-item><v-card-title>Ready to study</v-card-title></v-card-item>
          <v-list density="comfortable">
            <v-list-item v-for="t in eligible" :key="t.id" :title="t.title" :to="route('studysmart.topics.show', t.id)" prepend-icon="ri-play-circle-line" />
            <v-list-item v-if="eligible.length === 0" title="Nothing open yet" subtitle="Complete an assessment to unlock topics." />
          </v-list>
        </v-card>
      </v-col>
      <v-col cols="12" md="4">
        <v-card rounded="lg" variant="outlined" class="h-100">
          <v-card-item><v-card-title>Locked</v-card-title></v-card-item>
          <v-list density="comfortable">
            <v-list-item v-for="t in locked" :key="t.id" :title="t.title" :subtitle="`Needs: ${t.unmet.join(', ')}`" prepend-icon="ri-lock-line" />
            <v-list-item v-if="locked.length === 0" title="No locked topics" />
          </v-list>
        </v-card>
      </v-col>
      <v-col cols="12" md="4">
        <v-card rounded="lg" variant="outlined" class="h-100">
          <v-card-item><v-card-title>Mastered</v-card-title></v-card-item>
          <v-list density="comfortable">
            <v-list-item v-for="t in mastered" :key="t.id" :title="t.title" prepend-icon="ri-checkbox-circle-line" />
            <v-list-item v-if="mastered.length === 0" title="None yet" />
          </v-list>
        </v-card>
      </v-col>
    </v-row>
    <Link :href="route('studysmart.subjects')" class="d-inline-block mt-4">Change subjects</Link>
  </div>
</template>
