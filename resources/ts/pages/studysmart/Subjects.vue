<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'

interface Subject { id: number; name: string; description: string | null; topic_count: number }
const props = defineProps<{ subjects: Subject[]; selected: number[] }>()
const form = useForm({ subject_ids: [...props.selected] as number[] })
const submit = () => form.post(route('studysmart.subjects.save'), { preserveScroll: true })
const chosen = computed(() => form.subject_ids.length)
</script>

<template>
  <div>
    <div class="page-head">
      <div class="page-head__text">
        <h1 class="text-h5 font-weight-bold mb-1">Your subjects</h1>
        <p class="text-body-2 text-medium-emphasis mb-0">Plans, the learning path and flashcards only use the subjects you select.</p>
      </div>
      <div class="page-head__actions">
        <v-chip size="small" variant="tonal" color="primary">{{ chosen }} selected</v-chip>
      </div>
    </div>

    <v-form @submit.prevent="submit">
      <v-row>
        <v-col v-for="s in subjects" :key="s.id" cols="12" sm="6" lg="4">
          <label class="subject-card d-flex align-start ga-4 pa-5 rounded-xl" :class="{ 'subject-card--on': form.subject_ids.includes(s.id) }">
            <v-checkbox-btn
              v-model="form.subject_ids"
              :value="s.id"
              color="primary"
              density="comfortable"
              class="mt-n1"
              :aria-label="s.name"
            />
            <div style="min-width: 0">
              <div class="text-subtitle-1 font-weight-semibold">{{ s.name }}</div>
              <div v-if="s.description" class="text-body-2 text-medium-emphasis mt-1">{{ s.description }}</div>
              <div class="text-caption text-medium-emphasis mt-3">{{ s.topic_count }} topics</div>
            </div>
          </label>
        </v-col>
      </v-row>

      <v-alert v-if="subjects.length === 0" type="info" variant="tonal" rounded="lg" class="mt-2">No subjects are published yet.</v-alert>

      <div v-if="subjects.length" class="page-head__actions justify-end mt-6">
        <v-btn type="submit" color="primary" size="large" class="text-none" :loading="form.processing">Save subjects</v-btn>
      </div>
    </v-form>
  </div>
</template>

<style scoped>
.subject-card {
  border: 1px solid rgb(var(--v-theme-on-surface), 0.1);
  background: rgb(var(--v-theme-surface));
  cursor: pointer;
  height: 100%;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
}
.subject-card:hover {
  box-shadow: 0 8px 22px rgb(15 23 42 / 8%);
  transform: translateY(-2px);
}
.subject-card--on {
  border-color: rgb(var(--v-theme-primary));
  background: rgb(var(--v-theme-primary), 0.05);
}
</style>
