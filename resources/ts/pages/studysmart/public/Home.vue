<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'

interface Feature { title: string; text: string }
interface Testimonial { name: string; role: string | null; description: string; image_url: string | null; rating: number }
interface Slide { title: string; summary: string | null; image_url: string | null; url: string | null; button_label: string | null }
interface Popup { id: number; title: string; body: string; url: string | null }
const props = defineProps<{ features: Feature[]; testimonials: Testimonial[]; faqCount: number; sliders: Slide[]; popup: Popup | null }>()

const site = computed(() => (usePage().props.site ?? {}) as Record<string, string>)

// A popup is shown once per browser: after it is closed, it stays closed until the popup changes.
const popupOpen = ref(false)
const popupKey = () => `studysmart_popup_${props.popup?.id}`
const closePopup = () => {
  popupOpen.value = false
  try {
    if (props.popup) window.localStorage.setItem(popupKey(), '1')
  } catch {
    // Storage unavailable: the popup may show again on the next visit.
  }
}
onMounted(() => {
  if (!props.popup) return
  try {
    popupOpen.value = window.localStorage.getItem(popupKey()) !== '1'
  } catch {
    popupOpen.value = true
  }
})
</script>

<template>
  <div>
    <v-carousel v-if="sliders.length" height="360" hide-delimiter-background show-arrows="hover" cycle interval="6000" class="mb-0">
      <v-carousel-item v-for="(slide, i) in sliders" :key="i" :src="slide.image_url ?? undefined" cover>
        <div class="fill-height d-flex align-center justify-center" style="background: rgb(15 23 42 / 45%)">
          <div class="text-center text-white px-6" style="max-width: 760px">
            <h2 class="text-h4 font-weight-bold mb-2">{{ slide.title }}</h2>
            <p v-if="slide.summary" class="text-body-1 mb-4">{{ slide.summary }}</p>
            <v-btn v-if="slide.url" :href="slide.url" color="white" variant="flat" class="text-black">{{ slide.button_label ?? 'Find out more' }}</v-btn>
          </div>
        </div>
      </v-carousel-item>
    </v-carousel>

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

    <v-dialog v-if="popup" v-model="popupOpen" max-width="480" @update:model-value="(v: boolean) => !v && closePopup()">
      <v-card rounded="lg">
        <v-card-title class="pa-4 pb-2">{{ popup.title }}</v-card-title>
        <v-card-text class="text-body-1" style="white-space: pre-wrap">{{ popup.body }}</v-card-text>
        <v-card-actions class="pa-4 pt-0">
          <v-spacer />
          <v-btn variant="text" @click="closePopup">Close</v-btn>
          <v-btn v-if="popup.url" color="primary" :href="popup.url" @click="closePopup">Open</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </div>
</template>

<style scoped>
.hero {
  background: linear-gradient(180deg, rgb(37 99 235 / 0.08), transparent);
}
</style>
