<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

interface Subject { id: number; name: string; description: string | null; topic_count: number }
const props = defineProps<{ subjects: Subject[]; selected: number[] }>()
const form = useForm({ subject_ids: [...props.selected] as number[] })
const submit = () => form.post(route('studysmart.subjects.save'), { preserveScroll: true })
</script>

<template>
  <div>
    <h1 class="text-h5 mb-1">Your subjects</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">Plans, the learning path and flashcards only use the subjects you select.</p>
    <v-form @submit.prevent="submit">
      <v-row>
        <v-col v-for="s in subjects" :key="s.id" cols="12" md="6">
          <v-card rounded="lg" variant="outlined" class="pa-4 h-100">
            <v-checkbox v-model="form.subject_ids" :value="s.id" :label="s.name" color="primary" hide-details density="comfortable" />
            <div class="text-body-2 text-medium-emphasis mt-1">{{ s.description }}</div>
            <div class="text-caption mt-2">{{ s.topic_count }} topics</div>
          </v-card>
        </v-col>
      </v-row>
      <v-alert v-if="subjects.length === 0" type="info" variant="tonal" class="mt-4">No subjects are published yet.</v-alert>
      <v-btn type="submit" color="primary" class="mt-4" :loading="form.processing">Save subjects</v-btn>
    </v-form>
  </div>
</template>
