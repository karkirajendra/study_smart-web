<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { lines, text, useSite } from '../../../composables/useSite'
import PlannerDemo from '../../../components/PlannerDemo.vue'

interface Feature { title: string; text: string }
interface Testimonial { name: string; role: string | null; description: string; image_url: string | null; rating: number }
interface Slide { title: string; summary: string | null; image_url: string | null; url: string | null; button_label: string | null }
interface Popup { id: number; title: string; body: string; url: string | null }
const props = defineProps<{ features: Feature[]; testimonials: Testimonial[]; faqCount: number; sliders: Slide[]; popup: Popup | null }>()

const siteRef = useSite()

// Sections fade and rise in as they scroll into view.
onMounted(() => {
  const items = document.querySelectorAll<HTMLElement>('.reveal')
  if (!('IntersectionObserver' in window)) {
    items.forEach(el => el.classList.add('is-visible'))

    return
  }
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting) {
        e.target.classList.add('is-visible')
        io.unobserve(e.target)
      }
    })
  }, { threshold: 0.12 })
  items.forEach(el => io.observe(el))
})
const site = computed(() => siteRef.value)
const flag = (key: string, fallback = true) => (site.value[key] === undefined ? fallback : site.value[key] === '1')
const tints = ['37, 99, 235', '15, 118, 110', '217, 119, 6', '124, 58, 237']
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
  <div class="home">
    <!-- Sliders from the admin, when published -->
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

    <!-- Hero -->
    <section class="hero">
      <div class="hero-glow hero-glow-a" aria-hidden="true" />
      <div class="hero-glow hero-glow-b" aria-hidden="true" />
      <v-container style="max-width: 1200px" class="hero-inner py-14 py-md-20">
        <v-row align="center" no-gutters>
          <v-col cols="12" md="6" class="pr-md-10">
            <v-chip color="primary" variant="flat" size="small" class="mb-6 hero-kicker" prepend-icon="ri-sparkling-2-line">Adaptive study planner for students</v-chip>
            <h1 class="hero-title mb-5">{{ site['home.hero_title'] }}</h1>
            <p class="hero-sub mb-8">{{ site['home.hero_subtitle'] }}</p>
            <div class="d-flex flex-column flex-sm-row ga-3 mb-6">
              <v-btn color="primary" size="large" rounded="pill" class="text-none cta-main" :href="route('studysmart.register')" append-icon="ri-arrow-right-line">{{ site['home.cta_label'] || 'Create your free account' }}</v-btn>
              <v-btn variant="tonal" color="primary" size="large" rounded="pill" class="text-none" :href="route('studysmart.login')">I already have an account</v-btn>
            </div>
            <div class="hero-points d-flex flex-wrap ga-4 text-body-2">
              <span><v-icon icon="ri-check-line" size="18" color="success" class="mr-1" />Free to start</span>
              <span><v-icon icon="ri-check-line" size="18" color="success" class="mr-1" />Works on any device</span>
              <a v-if="faqCount" :href="route('faq')" class="text-primary font-weight-medium"><v-icon icon="ri-question-line" size="18" class="mr-1" />Read the FAQ</a>
            </div>
          </v-col>

          <v-col cols="12" md="6" class="hero-visual mt-12 mt-md-0">
            <div class="float-card float-card-top">
              <v-avatar color="success" variant="tonal" size="34"><v-icon icon="ri-check-double-line" size="18" /></v-avatar>
              <div>
                <div class="text-caption text-medium-emphasis">Mastery up</div>
                <div class="font-weight-bold">+14% this week</div>
              </div>
            </div>

            <v-card class="preview-card" rounded="xl" elevation="0">
              <div class="d-flex align-center px-6 pt-6 pb-4">
                <div>
                  <div class="text-caption text-medium-emphasis">Example plan</div>
                  <div class="text-h6 font-weight-bold">Tuesday</div>
                </div>
                <v-spacer />
                <v-progress-circular model-value="62" :size="54" :width="6" color="primary" aria-label="Example: 62 percent done">
                  <span class="text-caption font-weight-bold">62%</span>
                </v-progress-circular>
              </div>
              <div class="px-4 pb-6">
                <div v-for="(row, i) in [
                  { t: '09:00', title: 'Arrays: practice set', min: 45, icon: 'ri-book-open-line', color: 'primary', done: true },
                  { t: '10:00', title: 'Flashcard review (12 cards)', min: 24, icon: 'ri-stack-line', color: 'warning', done: true },
                  { t: '18:00', title: 'Assignment 2 draft', min: 60, icon: 'ri-task-line', color: 'error', done: false },
                ]" :key="i" class="plan-row d-flex align-center ga-3 pa-3 mb-2 rounded-lg" :class="row.done ? 'plan-row-done' : ''">
                  <v-avatar :color="row.color" variant="tonal" size="38" rounded="lg"><v-icon :icon="row.icon" size="18" /></v-avatar>
                  <div class="flex-grow-1" style="min-width: 0">
                    <div class="text-body-2 font-weight-semibold text-truncate" :class="row.done ? 'text-medium-emphasis' : ''">{{ row.title }}</div>
                    <div class="text-caption text-medium-emphasis">{{ row.t }} · {{ row.min }} min</div>
                  </div>
                  <v-icon :icon="row.done ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line'" :color="row.done ? 'success' : 'medium-emphasis'" size="20" />
                </div>
                <div class="text-caption text-medium-emphasis px-2 pt-2">Example only. Every item explains why it is there.</div>
              </div>
            </v-card>

            <div class="float-card float-card-bottom">
              <v-icon icon="ri-lightbulb-flash-line" color="warning" />
              <div class="text-caption">Due in 2 days: <strong>Assignment 2</strong></div>
            </div>
          </v-col>
        </v-row>
      </v-container>
    </section>

    <!-- Trust strip -->
    <section class="strip">
      <v-container style="max-width: 1200px">
        <div class="d-flex flex-wrap justify-space-around ga-6 py-6 strip-items">
          <div v-for="s in [
            { icon: 'ri-calendar-check-line', label: 'Plans that fit your week' },
            { icon: 'ri-lightbulb-line', label: 'Every item explains itself' },
            { icon: 'ri-refresh-line', label: 'Adapts after every quiz' },
            { icon: 'ri-shield-check-line', label: 'Your data stays yours' },
          ]" :key="s.label" class="d-flex align-center ga-3">
            <v-icon :icon="s.icon" color="primary" size="22" />
            <span class="text-body-2 font-weight-medium">{{ s.label }}</span>
          </div>
        </div>
      </v-container>
    </section>

    <!-- Features -->
    <section class="section reveal">
      <v-container style="max-width: 1200px">
        <div class="section-head text-center mb-12">
          <div class="eyebrow">Why StudySmart</div>
          <h2 class="section-title">Less guessing about what to study next</h2>
          <p class="section-lead">Four things that make the difference between revising a lot and revising the right thing.</p>
        </div>
        <v-row>
          <v-col v-for="(f, i) in features" :key="f.title" cols="12" sm="6" lg="3">
            <div class="feature h-100" :style="{ '--tint': tints[i % tints.length] }">
              <div class="feature-icon"><v-icon :icon="featureIcons[i % featureIcons.length]" size="26" /></div>
              <div class="feature-title">{{ f.title }}</div>
              <div class="feature-text">{{ f.text }}</div>
            </div>
          </v-col>
        </v-row>
      </v-container>
    </section>

    <!-- How it works -->
    <section v-if="flag('home.show_steps') && steps.length" class="section section-tinted reveal">
      <v-container style="max-width: 1100px">
        <div class="section-head text-center mb-12">
          <div class="eyebrow">How it works</div>
          <h2 class="section-title">Three steps to your first plan</h2>
        </div>
        <div class="timeline">
          <div v-for="(step, i) in steps" :key="step.title" class="timeline-step">
            <div class="timeline-dot">{{ i + 1 }}</div>
            <div class="timeline-card">
              <div class="text-subtitle-1 font-weight-bold mb-1">{{ step.title }}</div>
              <div class="text-body-2 text-medium-emphasis">{{ step.text }}</div>
            </div>
          </div>
        </div>
      </v-container>
    </section>

    <!-- Interactive demo -->
    <section class="section reveal">
      <v-container style="max-width: 1100px">
        <PlannerDemo />
      </v-container>
    </section>

    <!-- Testimonials -->
    <section v-if="flag('home.show_testimonials') && testimonials.length" class="section">
      <v-container style="max-width: 1200px">
        <div class="section-head text-center mb-12">
          <div class="eyebrow">Students</div>
          <h2 class="section-title">What students say</h2>
        </div>
        <v-row>
          <v-col v-for="t in testimonials" :key="t.name" cols="12" md="4">
            <figure class="quote h-100 d-flex flex-column">
              <v-icon icon="ri-double-quotes-l" class="quote-mark" size="40" />
              <div class="text-warning mb-3" :aria-label="`Rated ${t.rating} out of 5`">{{ '★'.repeat(t.rating) }}<span class="text-medium-emphasis">{{ '★'.repeat(5 - t.rating) }}</span></div>
              <blockquote class="text-body-1 mb-6 flex-grow-1">{{ t.description }}</blockquote>
              <figcaption class="d-flex align-center ga-3">
                <v-avatar color="primary" size="42"><span class="font-weight-bold">{{ t.name.charAt(0) }}</span></v-avatar>
                <div>
                  <div class="font-weight-semibold">{{ t.name }}</div>
                  <div v-if="t.role" class="text-caption text-medium-emphasis">{{ t.role }}</div>
                </div>
              </figcaption>
            </figure>
          </v-col>
        </v-row>
      </v-container>
    </section>

    <!-- FAQ teaser -->
    <v-container v-if="flag('home.show_faq_teaser') && faqCount" style="max-width: 1200px" class="pb-4">
      <div class="faq-band d-flex flex-wrap align-center ga-5 pa-6 pa-md-8">
        <v-avatar color="white" size="56"><v-icon icon="ri-question-answer-line" color="primary" size="28" /></v-avatar>
        <div class="flex-grow-1">
          <div class="text-h6 font-weight-bold">Questions about StudySmart?</div>
          <div class="text-body-2">Answers to the questions students ask most often.</div>
        </div>
        <v-btn :href="route('faq')" color="white" variant="flat" class="text-none text-primary font-weight-bold" rounded="pill">Open the FAQ</v-btn>
      </div>
    </v-container>

    <!-- Closing call to action -->
    <section class="section reveal">
      <v-container style="max-width: 1200px">
        <div class="cta-band text-center">
          <div class="cta-orb cta-orb-a" aria-hidden="true" />
          <div class="cta-orb cta-orb-b" aria-hidden="true" />
          <div class="position-relative">
            <h2 class="cta-title mb-3">Start with one week of planning</h2>
            <p class="cta-lead mb-8">Set your time once. StudySmart does the rest, and tells you why.</p>
            <v-btn color="white" size="x-large" rounded="pill" class="text-none text-primary font-weight-bold" :href="route('studysmart.register')">{{ site['home.cta_label'] || 'Create your free account' }}</v-btn>
          </div>
        </div>
      </v-container>
    </section>
  </div>
</template>

<style scoped>
.hero {
  position: relative;
  overflow: hidden;
  background: linear-gradient(180deg, rgb(var(--v-theme-primary), 0.08), transparent 70%);
}
.hero-glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(70px);
  opacity: 0.55;
  pointer-events: none;
}
.hero-glow-a {
  width: 520px;
  height: 520px;
  top: -180px;
  right: -120px;
  background: rgb(var(--v-theme-primary), 0.35);
}
.hero-glow-b {
  width: 420px;
  height: 420px;
  bottom: -160px;
  left: -140px;
  background: rgb(15 118 110 / 25%);
}
.hero-inner {
  position: relative;
}
.hero-title {
  font-family: var(--ss-font-display);
  font-size: clamp(2.3rem, 4.8vw, 3.8rem);
  font-weight: 700;
  line-height: 1.08;
  letter-spacing: -0.025em;
}
.hero-sub {
  font-size: 1.18rem;
  line-height: 1.6;
  color: rgb(var(--v-theme-on-surface), 0.72);
  max-width: 560px;
}
.hero-kicker {
  font-weight: 600;
}
.cta-main {
  box-shadow: 0 10px 24px rgb(var(--v-theme-primary), 0.35);
}
.hero-points span,
.hero-points a {
  display: inline-flex;
  align-items: center;
}
.hero-visual {
  position: relative;
  padding: 36px 28px 72px;
}
.preview-card {
  max-width: 420px;
  margin: 0 auto;
  background: rgb(var(--v-theme-surface));
  box-shadow: 0 30px 60px rgb(15 23 42 / 14%), 0 2px 6px rgb(15 23 42 / 6%) !important;
  border: 1px solid rgb(var(--v-theme-on-surface), 0.06);
}
.plan-row {
  background: rgb(var(--v-theme-on-surface), 0.03);
  border: 1px solid transparent;
}
.plan-row-done {
  opacity: 0.8;
}
.float-card {
  position: absolute;
  z-index: 2;
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border-radius: 16px;
  background: rgb(var(--v-theme-surface));
  box-shadow: 0 14px 30px rgb(15 23 42 / 14%);
  font-size: 0.92rem;
}
.float-card-top {
  top: -34px;
  right: -36px;
  animation: bob 6s ease-in-out infinite;
}
.float-card-bottom {
  bottom: -30px;
  left: 40px;
  animation: bob 7s ease-in-out infinite reverse;
}
@keyframes bob {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-8px); }
}
.strip {
  border-block: 1px solid rgb(var(--v-theme-on-surface), 0.07);
  background: rgb(var(--v-theme-surface));
}
.section {
  padding-block: 88px;
}
.reveal {
  opacity: 0;
  transform: translateY(28px);
  transition: opacity 0.7s ease, transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
}
.reveal.is-visible {
  opacity: 1;
  transform: none;
}
@media (prefers-reduced-motion: reduce) {
  .reveal {
    opacity: 1;
    transform: none;
    transition: none;
  }
}
.section-tinted {
  background: rgb(var(--v-theme-on-surface), 0.03);
}
.eyebrow {
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: rgb(var(--v-theme-primary));
  margin-bottom: 12px;
}
.section-title {
  font-family: var(--ss-font-display);
  font-size: clamp(1.8rem, 3.2vw, 2.5rem);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.15;
}
.section-lead {
  max-width: 560px;
  margin: 14px auto 0;
  color: rgb(var(--v-theme-on-surface), 0.7);
}
.feature {
  --tint: 37, 99, 235;
  padding: 28px;
  border-radius: 20px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgb(var(--v-theme-on-surface), 0.07);
  box-shadow: 0 1px 2px rgb(15 23 42 / 4%);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.feature:hover {
  transform: translateY(-4px);
  box-shadow: 0 18px 40px rgb(15 23 42 / 10%);
}
.feature-icon {
  width: 56px;
  height: 56px;
  border-radius: 16px;
  display: grid;
  place-items: center;
  margin-bottom: 20px;
  color: rgb(var(--tint));
  background: rgb(var(--tint), 0.12);
}
.feature-title {
  font-family: var(--ss-font-display);
  font-weight: 600;
  font-size: 1.08rem;
  margin-bottom: 8px;
}
.feature-text {
  font-size: 0.95rem;
  line-height: 1.6;
  color: rgb(var(--v-theme-on-surface), 0.7);
}
.timeline {
  position: relative;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 24px;
}
.timeline::before {
  content: "";
  position: absolute;
  top: 26px;
  left: 16%;
  right: 16%;
  height: 2px;
  background: linear-gradient(90deg, rgb(var(--v-theme-primary), 0.2), rgb(var(--v-theme-primary), 0.6), rgb(var(--v-theme-primary), 0.2));
}
.timeline-step {
  position: relative;
  text-align: center;
}
.timeline-dot {
  width: 54px;
  height: 54px;
  margin: 0 auto 18px;
  border-radius: 50%;
  display: grid;
  place-items: center;
  font-family: var(--ss-font-display);
  font-weight: 700;
  font-size: 1.2rem;
  color: #fff;
  background: linear-gradient(135deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-primary), 0.7));
  box-shadow: 0 10px 22px rgb(var(--v-theme-primary), 0.35);
  position: relative;
  z-index: 1;
}
.timeline-card {
  padding: 22px 18px;
  border-radius: 18px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgb(var(--v-theme-on-surface), 0.07);
}
.quote {
  position: relative;
  padding: 30px 28px 26px;
  border-radius: 20px;
  background: rgb(var(--v-theme-surface));
  border: 1px solid rgb(var(--v-theme-on-surface), 0.07);
  box-shadow: 0 1px 2px rgb(15 23 42 / 4%);
  margin: 0;
}
.quote-mark {
  position: absolute;
  top: 14px;
  right: 20px;
  color: rgb(var(--v-theme-primary), 0.18);
}
.quote blockquote {
  margin: 0;
  line-height: 1.65;
}
.faq-band {
  border-radius: 24px;
  background: linear-gradient(120deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-primary), 0.7));
  color: #fff;
  box-shadow: 0 18px 40px rgb(var(--v-theme-primary), 0.25);
}
.cta-band {
  position: relative;
  overflow: hidden;
  border-radius: 28px;
  padding: 72px 28px;
  background: linear-gradient(135deg, rgb(var(--v-theme-primary)), rgb(var(--v-theme-primary), 0.75));
  color: #fff;
  box-shadow: 0 24px 50px rgb(var(--v-theme-primary), 0.3);
}
.cta-orb {
  position: absolute;
  border-radius: 50%;
  background: rgb(255 255 255 / 12%);
  pointer-events: none;
}
.cta-orb-a {
  width: 260px;
  height: 260px;
  top: -110px;
  left: -60px;
}
.cta-orb-b {
  width: 200px;
  height: 200px;
  bottom: -90px;
  right: -40px;
}
.cta-title {
  font-family: var(--ss-font-display);
  font-size: clamp(1.8rem, 3.4vw, 2.6rem);
  font-weight: 700;
  color: #fff;
}
.cta-lead {
  color: rgb(255 255 255 / 88%);
  font-size: 1.1rem;
}
@media (max-width: 960px) {
  .timeline {
    grid-template-columns: 1fr;
  }
  .timeline::before {
    display: none;
  }
  .section {
    padding-block: 64px;
  }
}
@media (max-width: 600px) {
  .float-card {
    display: none;
  }
  .cta-band {
    padding: 52px 20px;
  }
}
</style>
