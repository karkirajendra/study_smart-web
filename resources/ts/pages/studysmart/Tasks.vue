<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import AppDatePicker from '@/components/AppDatePicker.vue'

interface Task { id: number; title: string; kind: string; deadline: string; exam_date: string | null; remaining_minutes: number; status: string }
const props = defineProps<{ tasks: Task[]; topics: { id: number; title: string }[] }>()

const form = useForm({ title: '', kind: 'assignment', deadline: '', exam_date: '', remaining_minutes: 60, topic_id: null as number | null })
const submit = () => form.post(route('studysmart.tasks.store'), {
  preserveScroll: true,
  onSuccess: () => form.reset('title', 'deadline', 'exam_date'),
})
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">Tasks and deadlines</h1>
    <v-row>
      <v-col cols="12" md="5">
        <v-card rounded="lg" variant="outlined" class="pa-4">
          <v-card-title class="px-0">Add a task</v-card-title>
          <v-form @submit.prevent="submit">
            <v-text-field v-model="form.title" label="Title" :error-messages="form.errors.title" />
            <v-select v-model="form.kind" label="Type" :items="[{ title: 'Assignment', value: 'assignment' }, { title: 'Exam preparation', value: 'exam_preparation' }]" />
            <AppDatePicker v-model="form.deadline" label="Deadline" />
            <AppDatePicker v-if="form.kind === 'exam_preparation'" v-model="form.exam_date" label="Exam date" />
            <v-text-field v-model.number="form.remaining_minutes" type="number" min="1" label="Estimated minutes left" :error-messages="form.errors.remaining_minutes" />
            <v-select v-model="form.topic_id" :items="topics" item-title="title" item-value="id" label="Linked topic (optional)" clearable />
            <v-btn type="submit" color="primary" block :loading="form.processing" :disabled="!form.title || !form.deadline">Add task</v-btn>
          </v-form>
        </v-card>
      </v-col>
      <v-col cols="12" md="7">
        <v-card rounded="lg" variant="outlined">
          <v-list lines="two">
            <v-list-item v-for="t in tasks" :key="t.id" :title="t.title" :subtitle="`${t.kind.replace('_', ' ')} · due ${t.deadline} · ${t.remaining_minutes} min left`">
              <template #append><v-chip size="small" variant="tonal">{{ t.status.replace('_', ' ') }}</v-chip></template>
            </v-list-item>
            <v-list-item v-if="tasks.length === 0" title="No tasks yet" subtitle="Add assignments and exam preparation to plan around deadlines." />
          </v-list>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>
