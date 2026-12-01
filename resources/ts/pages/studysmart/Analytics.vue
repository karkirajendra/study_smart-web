<script setup lang="ts">
interface MasteryRow { topic: string; mastery: number | null; evidence: number }
interface Deadline { id: number; title: string; deadline: string; remaining_minutes: number }
defineProps<{
  mastery: MasteryRow[]; study_minutes: number; completion_rate: number | null; items_finished: number
  revision_backlog: number; deadlines: Deadline[]
}>()
</script>

<template>
  <div>
    <h1 class="text-h5 mb-4">Your progress</h1>
    <v-row>
      <v-col v-for="stat in [
        { label: 'Study minutes', value: study_minutes },
        { label: 'Completion rate', value: completion_rate === null ? '—' : `${completion_rate}%` },
        { label: 'Items finished', value: items_finished },
        { label: 'Revision backlog', value: revision_backlog },
      ]" :key="stat.label" cols="6" md="3">
        <v-card rounded="lg" variant="outlined" class="pa-4">
          <div class="text-caption text-medium-emphasis">{{ stat.label }}</div>
          <div class="text-h5">{{ stat.value }}</div>
        </v-card>
      </v-col>
    </v-row>

    <v-row class="mt-2">
      <v-col cols="12" md="7">
        <v-card rounded="lg" variant="outlined">
          <v-card-item><v-card-title>Mastery by topic</v-card-title>
            <v-card-subtitle>Estimated from valid assessments only. Unknown means not yet assessed.</v-card-subtitle>
          </v-card-item>
          <v-list>
            <v-list-item v-for="m in mastery" :key="m.topic" :title="m.topic" :subtitle="`${m.evidence} assessment(s)`">
              <template #append>
                <div class="d-flex align-center ga-2" style="min-width: 180px">
                  <v-progress-linear :model-value="m.mastery ?? 0" height="8" rounded :color="(m.mastery ?? 0) >= 80 ? 'success' : (m.mastery ?? 0) >= 60 ? 'info' : 'warning'" />
                  <span class="text-body-2" style="min-width: 48px; text-align: right">{{ m.mastery === null ? 'unknown' : `${m.mastery}%` }}</span>
                </div>
              </template>
            </v-list-item>
            <v-list-item v-if="mastery.length === 0" title="No assessments taken yet" />
          </v-list>
        </v-card>
      </v-col>
      <v-col cols="12" md="5">
        <v-card rounded="lg" variant="outlined">
          <v-card-item><v-card-title>Upcoming deadlines</v-card-title></v-card-item>
          <v-list density="compact">
            <v-list-item v-for="d in deadlines" :key="d.id" :title="d.title" :subtitle="`${d.deadline} · ${d.remaining_minutes} min left`" />
            <v-list-item v-if="deadlines.length === 0" title="No open deadlines" />
          </v-list>
        </v-card>
      </v-col>
    </v-row>
  </div>
</template>
