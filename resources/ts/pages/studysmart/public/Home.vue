<script setup lang="ts">
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

interface Feature { title: string; text: string }
interface Testimonial { name: string; role: string | null; description: string; image_url: string | null; rating: number }
defineProps<{ features: Feature[]; testimonials: Testimonial[]; faqCount: number }>()

const site = computed(() => (usePage().props.site ?? {}) as Record<string, string>)
</script>

<template>
  <div>
    <section class="hero py-16 py-md-24 text-center">
      <v-container style="max-width: 880px">
        <h1 class="text-h3 text-md-h2 font-weight-bold mb-4">{{ site['home.hero_title'] }}</h1>
        <p class="text-h6 text-medium-emphasis font-weight-regular mb-8">{{ site['home.hero_subtitle'] }}</p>
        <div class="d-flex flex-column flex-sm-row justify-center ga-3">
          <v-btn color="primary" size="x-large" :href="route('studysmart.register')">{{ site['home.cta_label'] }}</v-btn>
          <v-btn variant="outlined" size="x-large" :href="route('studysmart.login')">I already have an account</v-btn>
        </div>
        <div v-if="faqCount" class="mt-4"><a :href="route('faq')">Read the FAQ</a></div>
      </v-container>
    </section>

    <v-container class="pb-16" style="max-width: 1100px">
      <v-row>
        <v-col v-for="f in features" :key="f.title" cols="12" md="6">
          <v-card rounded="xl" variant="outlined" class="pa-6 h-100">
            <v-card-title class="px-0 text-wrap">{{ f.title }}</v-card-title>
            <v-card-text class="px-0 text-medium-emphasis">{{ f.text }}</v-card-text>
          </v-card>
        </v-col>
      </v-row>
    </v-container>

    <v-container v-if="testimonials.length" class="pb-16" style="max-width: 1100px">
      <h2 class="text-h5 font-weight-bold text-center mb-6">What students say</h2>
      <v-row>
        <v-col v-for="t in testimonials" :key="t.name" cols="12" md="4">
          <v-card rounded="xl" variant="flat" color="surface-variant" class="pa-6 h-100">
            <div class="mb-2" aria-label="Rating">{{ '★'.repeat(t.rating) }}{{ '☆'.repeat(5 - t.rating) }}</div>
            <p class="text-body-1 mb-4">“{{ t.description }}”</p>
            <div class="font-weight-medium">{{ t.name }}</div>
            <div v-if="t.role" class="text-body-2 text-medium-emphasis">{{ t.role }}</div>
          </v-card>
        </v-col>
      </v-row>
    </v-container>
  </div>
</template>

<style scoped>
.hero {
  background: linear-gradient(180deg, rgb(37 99 235 / 0.08), transparent);
}
</style>
