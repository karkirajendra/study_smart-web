<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { lines, text, useSite } from '../../../composables/useSite'

interface Feature { title: string; text: string }
interface Testimonial { name: string; role: string | null; description: string; image_url: string | null; rating: number }
interface Slide { title: string; summary: string | null; image_url: string | null; url: string | null; button_label: string | null }
interface Popup { id: number; title: string; body: string; url: string | null }
const props = defineProps<{ features: Feature[]; testimonials: Testimonial[]; faqCount: number; sliders: Slide[]; popup: Popup | null }>()

const siteRef = useSite()
const site = computed(() => siteRef.value)
const flag = (key: string, fallback = true) => (site.value[key] === undefined ? fallback : site.value[key] === '1')
const featureIcons = ['ri-calendar-check-line', 'ri-node-tree', 'ri-line-chart-line', 'ri-stack-line']
const steps = computed(() => lines(site.value, 'home.steps').map(line => { const [t, d] = line.split('|').map(x => x.trim()); return { title: t ?? line, text: d ?? '' } }))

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

    <!-- Intro -->
    <section class="intro">
      <v-container style="max-width: 1200px" class="py-12 py-md-16">
        <v-row align="center">
          <v-col cols="12" md="6">
            <v-chip color="primary" variant="tonal" size="small" class="mb-5" prepend-icon="ri-sparkling-2-line">Adaptive study planner</v-chip>
            <h1 class="intro-title font-weight-bold mb-5">{{ site['home.hero_title'] }}</h1>
            <p class="text-h6 text-medium-emphasis font-weight-regular mb-8" style="line-height: 1.5">{{ site['home.hero_subtitle'] }}</p>
            <div class="d-flex flex-column flex-sm-row ga-3">
              <v-btn color="primary" size="large" rounded="lg" class="text-none" :href="route('studysmart.register')" append-icon="ri-arrow-right-line">{{ site['home.cta_label'] || 'Create your free account' }}</v-btn>
              <v-btn variant="outlined" size="large" rounded="lg" class="text-none" :href="route('studysmart.login')">I already have an account</v-btn>
            </div>
            <div v-if="faqCount" class="mt-5 text-body-2"><a :href="route('faq')" class="text-primary">Read the FAQ</a> before you sign up</div>
          </v-col>
          <v-col cols="12" md="6">
            <!-- Illustrative preview of the daily plan (example data, not a real student's plan) -->
            <v-card rounded="xl" elevation="8" class="preview pa-5 mx-auto" max-width="460">
              <div class="d-flex align-center mb-4">
                <div>
                  <div class="text-caption text-medium-emphasis">Example plan</div>
                  <div class="text-subtitle-1 font-weight-bold">Today</div>
                </div>
                <v-spacer />
                <v-chip size="small" color="success" variant="tonal">2 h planned</v-chip>
              </div>
              <div v-for="(row, i) in [
                { t: '09:00', title: 'Arrays: practice set', min: 45, icon: 'ri-book-open-line', color: 'primary' },
                { t: '10:00', title: 'Flashcard review (12 cards)', min: 24, icon: 'ri-stack-line', color: 'warning' },
                { t: '18:00', title: 'Assignment 2 draft', min: 60, icon: 'ri-task-line', color: 'error' },
              ]" :key="i" class="d-flex align-center ga-3 pa-3 mb-2 rounded-lg preview-row">
                <v-avatar :color="row.color" variant="tonal" size="36"><v-icon :icon="row.icon" size="18" /></v-avatar>
                <div class="flex-grow-1" style="min-width: 0">
                  <div class="text-body-2 font-weight-medium text-truncate">{{ row.title }}</div>
                  <div class="text-caption text-medium-emphasis">{{ row.t }} · {{ row.min }} min</div>
                </div>
              </div>
              <div class="text-caption text-medium-emphasis mt-3">Each item says why it is there. The plan changes after every quiz.</div>
            </v-card>
          </v-col>
        </v-row>
      </v-container>
    </section>

    <!-- Features -->
    <v-container style="max-width: 1200px" class="py-12">
      <div class="text-center mb-10">
        <div class="text-overline text-primary mb-2">Why StudySmart</div>
        <h2 class="text-h4 font-weight-bold">Less guessing about what to study next</h2>
      </div>
      <v-row>
        <v-col v-for="(f, i) in features" :key="f.title" cols="12" sm="6" lg="3">
          <v-card rounded="xl" variant="flat" color="surface" class="feature-card pa-6 h-100" border>
            <v-avatar color="primary" variant="tonal" size="48" rounded="lg" class="mb-4"><v-icon :icon="featureIcons[i % featureIcons.length]" /></v-avatar>
            <div class="text-subtitle-1 font-weight-bold mb-2 text-wrap">{{ f.title }}</div>
            <div class="text-body-2 text-medium-emphasis">{{ f.text }}</div>
          </v-card>
        </v-col>
      </v-row>
    </v-container>

    <!-- How it works -->
    <section v-if="flag('home.show_steps') && steps.length" class="steps-band py-12">
      <v-container style="max-width: 1100px">
        <div class="text-center mb-10">
          <div class="text-overline text-primary mb-2">How it works</div>
          <h2 class="text-h4 font-weight-bold">Three steps to your first plan</h2>
        </div>
        <v-row>
          <v-col v-for="(step, i) in steps" :key="step.title" cols="12" md="4">
            <div class="d-flex flex-column align-center text-center px-4">
              <v-avatar color="primary" size="56" class="mb-4 text-h6 font-weight-bold">{{ i + 1 }}</v-avatar>
              <div class="text-subtitle-1 font-weight-bold mb-2">{{ step.title }}</div>
              <div class="text-body-2 text-medium-emphasis">{{ step.text }}</div>
            </div>
          </v-col>
        </v-row>
      </v-container>
    </section>

    <!-- Testimonials -->
    <v-container v-if="flag('home.show_testimonials') && testimonials.length" style="max-width: 1200px" class="py-12">
      <div class="text-center mb-10">
        <div class="text-overline text-primary mb-2">Students</div>
        <h2 class="text-h4 font-weight-bold">What students say</h2>
      </div>
      <v-row>
        <v-col v-for="t in testimonials" :key="t.name" cols="12" md="4">
          <v-card rounded="xl" variant="flat" color="surface" border class="pa-6 h-100 d-flex flex-column">
            <div class="text-warning mb-3" :aria-label="`Rated ${t.rating} out of 5`">{{ '★'.repeat(t.rating) }}<span class="text-medium-emphasis">{{ '★'.repeat(5 - t.rating) }}</span></div>
            <p class="text-body-1 mb-5 flex-grow-1">“{{ t.description }}”</p>
            <div class="d-flex align-center ga-3">
              <v-avatar color="primary" variant="tonal" size="40"><span class="text-body-2 font-weight-bold">{{ t.name.charAt(0) }}</span></v-avatar>
              <div>
                <div class="font-weight-medium">{{ t.name }}</div>
                <div v-if="t.role" class="text-caption text-medium-emphasis">{{ t.role }}</div>
              </div>
            </div>
          </v-card>
        </v-col>
      </v-row>
    </v-container>

    <!-- FAQ teaser -->
    <v-container v-if="flag('home.show_faq_teaser') && faqCount" style="max-width: 1200px" class="pb-4">
      <v-card rounded="xl" variant="tonal" color="primary" class="pa-6 d-flex flex-wrap align-center ga-4">
        <v-icon icon="ri-question-answer-line" size="32" />
        <div class="flex-grow-1">
          <div class="text-h6 font-weight-bold">Questions about StudySmart?</div>
          <div class="text-body-2">Find answers on the FAQ page.</div>
        </div>
        <v-btn :href="route('faq')" variant="flat" color="primary" class="text-none" rounded="lg">Open the FAQ</v-btn>
      </v-card>
    </v-container>

    <!-- Closing call to action -->
    <v-container style="max-width: 1200px" class="py-12">
      <v-card rounded="xl" color="primary" variant="flat" class="pa-10 pa-md-14 text-center cta-band">
        <h2 class="text-h4 font-weight-bold mb-3">Start with one week of planning</h2>
        <p class="text-body-1 mb-8" style="opacity: 0.92">Set your time once. StudySmart does the rest, and tells you why.</p>
        <v-btn color="white" size="x-large" rounded="lg" class="text-none text-primary font-weight-bold" :href="route('studysmart.register')">{{ site['home.cta_label'] || 'Create your free account' }}</v-btn>
      </v-card>
    </v-container>
  </div>
</template>

<style scoped>
.intro {
  background: radial-gradient(1000px 420px at 85% -10%, rgb(var(--v-theme-primary), 0.16), transparent 60%);
}
.intro-title {
  font-size: clamp(2.2rem, 4.5vw, 3.4rem);
  line-height: 1.12;
  letter-spacing: -0.02em;
}
.feature-card {
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.feature-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 12px 28px rgb(15 23 42 / 10%);
}
.preview-row {
  background: rgb(var(--v-theme-on-surface), 0.05);
}
.steps-band {
  background: rgb(var(--v-theme-on-surface), 0.025);
}
.cta-band {
  background: linear-gradient(135deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-primary), 0.78)) !important;
  color: #fff;
}
</style>
