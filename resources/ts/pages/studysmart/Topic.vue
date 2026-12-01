<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

interface Question { id: number; question: string; options: string[] }
interface Resource { resource: { id: number; title: string; type: string; location: string | null; description: string | null }; score: number | null; matched_terms: string[]; fallback: boolean }
interface Attempt { score: number | null; scored_questions: number; correct_answers: number; is_valid: boolean; submitted_at: string }

const props = defineProps<{
  topic: { id: number; title: string; description: string | null; estimated_minutes: number }
  mastery: number | null
  status: string
  questions: Question[]
  resources: Resource[]
  resources_fallback: boolean
  last_attempt: Attempt | null
}>()

// One id per page view, so a double-click or a retry cannot apply the same attempt twice (spec FR-03).
const submissionId = ref(crypto.randomUUID())
const picked = reactive<Record<number, number>>({})
const form = useForm({ submission_uuid: submissionId.value, answers: {} as Record<number, number> })

const statusColor: Record<string, string> = { mastered: 'success', developing: 'info', weak: 'warning', unknown: 'default' }

const submit = () => {
  form.submission_uuid = submissionId.value
  form.answers = { ...picked }
  form.post(route('studysmart.topics.assess', props.topic.id), { preserveScroll: true })
}
</script>

<template>
  <div>
    <div class="text-body-2 mb-2"><a :href="route('studysmart.path')">← Learning path</a></div>
    <div class="d-flex flex-wrap align-center mb-4 ga-2">
      <div>
        <h1 class="text-h5">{{ topic.title }}</h1>
        <div class="text-body-2 text-medium-emphasis">{{ topic.estimated_minutes }} min session · {{ topic.description }}</div>
      </div>
      <v-spacer />
      <v-chip :color="statusColor[status]" variant="tonal">
        {{ status }}<span v-if="mastery !== null"> · {{ mastery }}%</span>
      </v-chip>
    </div>

    <v-alert v-if="$page.props.flash?.status" type="success" variant="tonal" class="mb-4">{{ $page.props.flash.status }}</v-alert>

    <v-row>
      <v-col cols="12" md="5">
        <v-card rounded="lg" variant="outlined" class="mb-4">
          <v-card-item><v-card-title>Resources</v-card-title>
            <v-card-subtitle v-if="resources_fallback">Curated for this topic (no close text match)</v-card-subtitle>
          </v-card-item>
          <v-list density="comfortable">
            <v-list-item v-for="r in resources" :key="r.resource.id" :title="r.resource.title" :subtitle="r.resource.description ?? ''" :href="r.resource.location ?? undefined" target="_blank">
              <template #append>
                <v-chip size="x-small" variant="tonal">{{ r.resource.type }}</v-chip>
              </template>
            </v-list-item>
            <v-list-item v-if="resources.length === 0" title="No resources linked yet" />
          </v-list>
        </v-card>
        <v-card v-if="last_attempt" rounded="lg" variant="outlined" class="pa-4">
          <div class="text-subtitle-2">Last attempt</div>
          <div class="text-body-2">
            {{ last_attempt.is_valid ? `${Math.round(last_attempt.score ?? 0)}% (${last_attempt.correct_answers}/${last_attempt.scored_questions})` : 'Incomplete — not counted toward mastery' }}
          </div>
        </v-card>
      </v-col>

      <v-col cols="12" md="7">
        <v-card rounded="lg" variant="outlined" class="pa-4">
          <v-card-title class="px-0">Check your understanding</v-card-title>
          <v-alert v-if="questions.length === 0" type="info" variant="tonal">No questions are published for this topic yet.</v-alert>
          <v-form v-else @submit.prevent="submit">
            <div v-for="(q, qi) in questions" :key="q.id" class="mb-5">
              <div class="font-weight-medium mb-1">{{ qi + 1 }}. {{ q.question }}</div>
              <v-radio-group v-model="picked[q.id]" density="compact" hide-details>
                <v-radio v-for="(opt, oi) in q.options" :key="oi" :label="opt" :value="oi" />
              </v-radio-group>
            </div>
            <div class="text-body-2 text-medium-emphasis mb-3">
              Answer every question to update your mastery. Scoring is 100 × correct ÷ questions.
            </div>
            <v-btn type="submit" color="primary" :loading="form.processing" :disabled="Object.keys(picked).length === 0">Submit answers</v-btn>
          </v-form>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>
