<script setup lang="ts">
import { computed, ref } from 'vue'

interface Faq { question: string; answer: string; short_answer: string | null }
interface Category { name: string; faqs: Faq[] }
const props = defineProps<{ categories: Category[]; uncategorised: Faq[] }>()

/** Tabs: "All" first, then each category, then uncategorised questions as "General". */
const groups = computed<Category[]>(() => {
  const list = [...props.categories]
  if (props.uncategorised.length) list.push({ name: 'General', faqs: props.uncategorised })

  return list
})
const total = computed(() => groups.value.reduce((n, g) => n + g.faqs.length, 0))
const tab = ref('all')
const search = ref('')

const visibleGroups = computed(() => {
  const q = search.value.trim().toLowerCase()
  const pick = (g: Category) => ({
    ...g,
    faqs: g.faqs.filter(f => !q || f.question.toLowerCase().includes(q) || (f.short_answer ?? '').toLowerCase().includes(q)),
  })

  return groups.value.map(pick).filter(g => g.faqs.length > 0 || !q)
})

const allFaqs = computed(() => visibleGroups.value.flatMap(g => g.faqs.map(f => ({ ...f, group: g.name }))))
const count = (name: string) => (name === 'all' ? total.value : groups.value.find(g => g.name === name)?.faqs.length ?? 0)
</script>

<template>
  <div class="faq-page">
    <section class="faq-hero">
      <v-container style="max-width: 980px" class="py-12 py-md-16 text-center">
        <div class="eyebrow mb-3">Help centre</div>
        <h1 class="faq-title mb-3">Frequently asked questions</h1>
        <p class="text-body-1 text-medium-emphasis mb-8">Answers to the questions students ask most often.</p>
        <v-text-field
          v-model="search"
          placeholder="Search questions"
          prepend-inner-icon="ri-search-line"
          variant="solo"
          rounded="pill"
          flat
          hide-details
          clearable
          class="faq-search mx-auto"
          aria-label="Search questions"
        />
      </v-container>
    </section>

    <v-container style="max-width: 980px" class="pb-16">
      <v-card rounded="xl" variant="flat" border class="faq-card">
        <v-tabs v-model="tab" color="primary" show-arrows class="faq-tabs px-2">
          <v-tab value="all" class="text-none">All <span class="tab-count">{{ count('all') }}</span></v-tab>
          <v-tab v-for="g in groups" :key="g.name" :value="g.name" class="text-none">
            {{ g.name }} <span class="tab-count">{{ count(g.name) }}</span>
          </v-tab>
        </v-tabs>
        <v-divider />

        <v-window v-model="tab" class="pa-4 pa-md-6">
          <v-window-item value="all">
            <v-expansion-panels v-if="allFaqs.length" variant="accordion" class="faq-panels">
              <v-expansion-panel v-for="f in allFaqs" :key="f.group + f.question" :title="f.question" rounded="lg">
                <template #text>
                  <div class="faq-answer" v-html="f.answer" />
                  <div class="text-caption text-medium-emphasis mt-3">{{ f.group }}</div>
                </template>
              </v-expansion-panel>
            </v-expansion-panels>
            <div v-else class="text-center py-10 text-medium-emphasis">{{ search ? `No questions match “${search}”.` : 'No questions yet.' }}</div>
          </v-window-item>

          <v-window-item v-for="g in groups" :key="g.name" :value="g.name">
            <v-expansion-panels v-if="visibleGroups.find(v => v.name === g.name)?.faqs.length" variant="accordion" class="faq-panels">
              <v-expansion-panel v-for="f in visibleGroups.find(v => v.name === g.name)?.faqs" :key="f.question" :title="f.question" rounded="lg">
                <template #text><div class="faq-answer" v-html="f.answer" /></template>
              </v-expansion-panel>
            </v-expansion-panels>
            <div v-else class="text-center py-10 text-medium-emphasis">No questions in this section.</div>
          </v-window-item>
        </v-window>
      </v-card>

      <v-alert v-if="!groups.length" type="info" variant="tonal" rounded="lg" class="mt-6">No questions have been published yet.</v-alert>

      <div class="text-center mt-10">
        <div class="text-body-1 mb-3">Still need help?</div>
        <v-btn :href="route('contact')" color="primary" rounded="pill" size="large" class="text-none" prepend-icon="ri-mail-send-line">Contact us</v-btn>
      </div>
    </v-container>
  </div>
</template>

<style scoped>
.faq-hero {
  background: linear-gradient(180deg, rgb(var(--v-theme-primary), 0.08), transparent);
}
.eyebrow {
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: rgb(var(--v-theme-primary));
}
.faq-title {
  font-family: var(--ss-font-display);
  font-size: clamp(2rem, 4vw, 2.8rem);
  font-weight: 700;
  letter-spacing: -0.02em;
}
.faq-search {
  max-width: 520px;
  box-shadow: 0 8px 24px rgb(15 23 42 / 8%);
}
.faq-card {
  overflow: hidden;
  box-shadow: 0 10px 30px rgb(15 23 42 / 6%);
}
.faq-tabs {
  background: rgb(var(--v-theme-surface));
}
.tab-count {
  display: inline-block;
  min-width: 22px;
  margin-left: 6px;
  padding: 0 6px;
  border-radius: 999px;
  font-size: 0.72rem;
  line-height: 20px;
  background: rgb(var(--v-theme-on-surface), 0.08);
}
.faq-panels :deep(.v-expansion-panel-title) {
  font-weight: 600;
}
.faq-answer {
  line-height: 1.7;
  color: rgb(var(--v-theme-on-surface), 0.82);
}
</style>
