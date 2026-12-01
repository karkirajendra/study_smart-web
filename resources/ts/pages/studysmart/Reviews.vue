<script setup lang="ts">
import { computed, ref } from 'vue'
import { router } from '@inertiajs/vue3'

interface Card { flashcard_id: number; prompt: string; answer: string }
const props = defineProps<{ date: string; cards: Card[] }>()

const index = ref(0)
const revealed = ref(false)
const current = computed(() => props.cards[index.value] ?? null)

// Four buttons map onto SM-2 quality scores; "Again" resets the card for tomorrow (spec §8).
const ratings = [
  { label: 'Again', quality: 1, color: 'error' },
  { label: 'Hard', quality: 3, color: 'warning' },
  { label: 'Good', quality: 4, color: 'primary' },
  { label: 'Easy', quality: 5, color: 'success' },
]

const rate = (quality: number) => {
  if (!current.value) return
  router.post(route('studysmart.reviews.rate', current.value.flashcard_id), {
    quality,
    review_uuid: crypto.randomUUID(),
  }, {
    preserveScroll: true,
    onSuccess: () => { revealed.value = false; index.value = 0 },
  })
}
</script>

<template>
  <div>
    <h1 class="text-h5 mb-1">Flashcards due today</h1>
    <p class="text-body-2 text-medium-emphasis mb-4">{{ cards.length }} card(s) due on {{ date }}. Rate honestly; the schedule adapts to your answers.</p>

    <v-card v-if="current" rounded="lg" variant="outlined" class="pa-6 text-center" max-width="640" style="margin: 0 auto">
      <div class="text-caption text-medium-emphasis mb-2">Card {{ index + 1 }} of {{ cards.length }}</div>
      <div class="text-h6 mb-6">{{ current.prompt }}</div>
      <v-expand-transition>
        <div v-if="revealed" class="text-body-1 mb-6 pa-4 rounded-lg bg-surface-variant">{{ current.answer }}</div>
      </v-expand-transition>
      <v-btn v-if="!revealed" color="primary" size="large" block @click="revealed = true">Show answer</v-btn>
      <div v-else class="d-flex flex-wrap justify-center ga-2">
        <v-btn v-for="r in ratings" :key="r.label" :color="r.color" variant="tonal" @click="rate(r.quality)">{{ r.label }}</v-btn>
      </div>
    </v-card>
    <v-alert v-else type="success" variant="tonal" max-width="640" style="margin: 0 auto">You are up to date. Nothing is due right now.</v-alert>
  </div>
</template>
